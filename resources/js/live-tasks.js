const list = document.getElementById('task-list'
);

let timer; 

async function refreshTaskList() {
    const response = await fetch(window.location.href, {
        credentials: 'same-origin'
    });


    if (!response.ok) return;

    const html = await response.text();
    const page = new DOMParser().parseFromString(html, 'text/html');

    const fresh = page.getElementById('task-list');

    if (fresh &&list) {
        list.innerHTML = fresh.innerHTML;
    }
}

if (list && window.Echo) {
    window.Echo.private(`tasks.${list.dataset.userId}`).listen('.task.changed', () => {
        clearTimeout(timer);
        timer = setTimeout(refreshTaskList, 300);
    });
}