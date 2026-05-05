<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PHP + MongoDB To-Do</title>
    <style>

        body { font-family: system-ui, sans-serif; max-width: 600px; margin: 2rem auto; padding: 0 1rem; color: #333; }
        form { display: flex; gap: 0.5rem; margin-bottom: 1rem; }
        input { flex: 1; padding: 0.5rem; border: 1px solid #ccc; border-radius: 4px; }
        button { padding: 0.5rem 1rem; border: none; background: #007bff; color: white; border-radius: 4px; cursor: pointer; }
        button:hover { background: #0056b3; }
        #filters { margin-bottom: 1rem; }
        #filters button { background: #e9ecef; color: #333; margin-right: 0.3rem; }
        #filters button.active { background: #007bff; color: white; }
        .task { display: flex; justify-content: space-between; align-items: center; padding: 0.6rem; border-bottom: 1px solid #eee; }
        .completed span { text-decoration: line-through; color: #888; }
        .actions button { background: transparent; color: #007bff; padding: 0.2rem 0.5rem; font-size: 0.9rem; }
        .actions button:hover { background: #f0f0f0; }
        
    </style>
</head>
<body>
    <h1>📝 To-Do List</h1>
    <form id="addForm">
        <input type="text" id="taskInput" placeholder="What needs to be done?" required>
        <button type="submit">Add</button>
    </form>

    <div id="filters">
        <button data-filter="all" class="active">All</button>
        <button data-filter="pending">Pending</button>
        <button data-filter="completed">Completed</button>
    </div>

    <div id="taskList"></div>

    <script>
        const api = 'api.php';
        let currentFilter = 'all';

        const escapeHtml = str => {
            const div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        };

        async function fetchTasks() {
            const res = await fetch(`${api}?action=list&filter=${currentFilter}`);
            const data = await res.json();
            const list = document.getElementById('taskList');
            
            if (!data.success || !data.tasks.length) {
                list.innerHTML = '<p style="color:#888;">No tasks found.</p>';
                return;
            }

            list.innerHTML = data.tasks.map(t => `
                <div class="task ${t.completed ? 'completed' : ''}" data-id="${t.id}">
                    <span>${escapeHtml(t.title)}</span>
                    <div class="actions">
                        <button onclick="toggleTask('${t.id}', ${!t.completed})">${t.completed ? 'Undo' : 'Done'}</button>
                        <button onclick="deleteTask('${t.id}')">Delete</button>
                    </div>
                </div>
            `).join('');
        }

        document.getElementById('addForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const input = document.getElementById('taskInput');
            await fetch(`${api}?action=add`, {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({title: input.value})
            });
            input.value = '';
            fetchTasks();
        });

        window.toggleTask = async (id, status) => {
            await fetch(`${api}?action=update`, {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id, completed: status})
            });
            fetchTasks();
        };

        window.deleteTask = async (id) => {
            if (!confirm('Delete this task?')) return;
            await fetch(`${api}?action=delete`, {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id})
            });
            fetchTasks();
        };

        document.getElementById('filters').addEventListener('click', (e) => {
            if (e.target.tagName === 'BUTTON') {
                document.querySelectorAll('#filters button').forEach(b => b.classList.remove('active'));
                e.target.classList.add('active');
                currentFilter = e.target.dataset.filter;
                fetchTasks();
            }
        });

        fetchTasks();
    </script>
</body>
</html>