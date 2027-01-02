<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\DocumentHelper;
use App\Models\Document;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

class DocumentUploadController extends Controller
{
    public function index() {
        
        $documents = $this->user()->documents()->latest()->paginate(10);

        return view('documents.index', [
            "documents" => $documents,
            "documentCount"=>$user->documentCount(), 
            "canUpload"=>$user->canUploadDocument()
        ]);
    }

    public function create() {
        $user = User::findOrFail(session('user_id'));

        if (!$user->canUploadDocument()) {
            return redirect()->route('documents.index')->with('error', 'you have reached the maximum of 5 documents');
        }

        return view('documents.upload',['documentCount'=>$user->documentCount()]);
    }

    public function store(Request $request) {
        $user = User::lockForUpdate()->findOrFail(session('user_id'));

        if(!$request->hasFile('document')) {
            return response()->json([
                'success'=>false, 
                'error'=>'no file provided'
            ],400);
        }

        $file = $request->file('document');
        $size = $file->getSize();
        $type = strtolower($file->getClientOriginalExtension());
        $validation=DocumentHeler::validateDocument($file);

        if(!$validation['valid']) {
            return response()->json([
                'success'=>false, 
                'error'=>$validation['errors'],
            ],422);
        }

        $outcome = DB::transaction(function () use ($file, $size, $type) {
            if (! $user->canUploadDocument()) {
                return ['status'=>'limit'];
            }
            $result = DocumentHelper::uploadDocument($file, $user->id);

            if(!$result['success']) {
            return response()->json([
                'success'=> false, 
                "errors" => $result['errors']
            ], 422);
             }

             try {

            $document = $user->documents()->create([
            'original_filename' => $file->getClientOriginalName(),
            'stored_filename' => $result['filename'], 
            'file_type' => $type,
            'file_size' => $size,
            'file_path' => 'documents/' . $user->id . '/' . $result['filename'],
                ]);

             }
            
             catch (\Throwable $e) {
                Storage::disk('local')->delete($path);
                throw $e;
             }
            return ['status'=>'ok', 'document'=>$document];

        });

        if ($outcome['status'=== 'limit']) {
            return response()->json([
                'success'=>false, 'error'=>'max uploads reached',
            ], 422);
        }

        if ($outcome['status'=== 'invalid']) {
            return response()->json([
                'success'=>false, 'error'=>$outcome['errors'],
            ], 422);
        }
        
        $document = $outcome['document'];

        return response()->json([
            'success'=>true, 
            'message'=>'document uploaded successfully',
            'document'=>[
                'id'=>$document->id,
                'filename'=>$document->original_filename,
                'size'=>$document->file_size_formatted,
                'type'=>$document->file_type,
                'download_url'=>$document->download_url
            ]
        ]);
    }

    public function download( $id) {

        $document = $this->user()->documents()->findOrFail($id);

        

        $filePath = Storage::disk('local')->path($document->file_path);

        if (!Storage::disk('local')->exists($document->file_path)) {
            abort(404, 'File not found');
}

        $mimetype = DocumentHelper::getDocumentMimeType($document->file_type);

        return response()->download(
            $filePath, 
            $document->original_filename, 
            ["Content-Type" =>$mimetype]
        );
    }

    public function destroy($id) {
        $document = $this->user()->documents()->findOrFail($id);
        

        DocumentHelper::deleteDocument($document->stored_filename, $this->user()->id);
        $document->delete();
        Log::info('deleted document', ['user_id'=>$this->user()->id]);
        return response()->json([
            'success'=>true, 'message'=>'document deleted'
        ]);
    }

    public function view(Document $document) {
        abort_if($document->user_id !== session('user_id'),403);
        abort_unless(Storage::disk('local')->exists($document->file_path),404);

        $type = Storage::disk('local')->mimeType($document->file_path);

        abort_unless(in_array($type, ["application/pdf", 
                "application/vnd.openxmlformats-officedocument.wordprocessingml.document", 
                "text/csv", 
                "application/csv", 
                "text/plain"], true), 415);

        return Storage::disk('local')->response(
            $document->file_path, $document->original_file_name, ['Content-Type'=>$type], 'inline'
        );

    }


}
