// Загрузка контента
async function loadContent() {
    try {
        const response = await fetch('api/content.php?action=get_all');
        const content = await response.json();
        
        const container = document.getElementById('content');
        if (container) {
            container.innerHTML = '';
            
            content.forEach(item => {
                const div = document.createElement('div');
                div.className = 'content-item';
                div.innerHTML = `
                    <h3>${item.title}</h3>
                    <p>${item.content.substring(0, 200)}...</p>
                    <small>Автор: ${item.author} | Дата: ${item.date}</small>
                `;
                container.appendChild(div);
            });
        }
    } catch (error) {
        console.error('Ошибка загрузки контента:', error);
    }
}

// Загрузка списка контента для dashboard
async function loadContentList() {
    const user = JSON.parse(localStorage.getItem('user'));
    if (!user) return;

    try {
        const response = await fetch('api/content.php?action=get_user&user_id=' + user.id);
        const content = await response.json();
        
        const container = document.getElementById('dashboard-content');
        container.innerHTML = '<h2>Мои статьи</h2>';
        
        const list = document.createElement('div');
        list.id = 'content-list';
        
        content.forEach(item => {
            const div = document.createElement('div');
            div.className = 'content-item';
            div.innerHTML = `
                <h3>${item.title}</h3>
                <p>${item.content.substring(0, 150)}...</p>
                <small>Дата: ${item.date}</small>
                <div>
                    <button onclick="editContent(${item.id})">Редактировать</button>
                    <button onclick="deleteContent(${item.id})">Удалить</button>
                </div>
            `;
            list.appendChild(div);
        });
        
        container.appendChild(list);
    } catch (error) {
        console.error('Ошибка загрузки списка:', error);
    }
}

// Показать форму добавления
function showAddForm() {
    const container = document.getElementById('dashboard-content');
    container.innerHTML = `
        <h2>Добавить статью</h2>
        <div class="editor">
            <input type="text" id="content-title" placeholder="Заголовок">
            <textarea id="content-body" placeholder="Содержание"></textarea>
            <button onclick="saveContent()">Сохранить</button>
            <button onclick="loadContentList()">Отмена</button>
        </div>
    `;
}

// Сохранение контента
async function saveContent() {
    const user = JSON.parse(localStorage.getItem('user'));
    const title = document.getElementById('content-title').value;
    const content = document.getElementById('content-body').value;

    if (!title || !content) {
        alert('Заполните все поля');
        return;
    }

    try {
        const response = await fetch('api/content.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'create',
                user_id: user.id,
                title: title,
                content: content,
                author: user.username
            })
        });

        const result = await response.json();
        
        if (result.success) {
            alert('Статья сохранена!');
            loadContentList();
        } else {
            alert('Ошибка: ' + result.message);
        }
    } catch (error) {
        alert('Ошибка соединения');
    }
}

// Удаление контента
async function deleteContent(id) {
    if (!confirm('Удалить статью?')) return;

    try {
        const response = await fetch('api/content.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'delete',
                id: id
            })
        });

        const result = await response.json();
        
        if (result.success) {
            alert('Статья удалена!');
            loadContentList();
        }
    } catch (error) {
        alert('Ошибка соединения');
    }
}

// Показать профиль
function showProfile() {
    const user = JSON.parse(localStorage.getItem('user'));
    const container = document.getElementById('dashboard-content');
    
    container.innerHTML = `
        <h2>Профиль</h2>
        <div class="profile">
            <p><strong>Имя пользователя:</strong> ${user.username}</p>
            <p><strong>ID:</strong> ${user.id}</p>
            <p><strong>Дата регистрации:</strong> ${user.created_at}</p>
            <button onclick="changePassword()">Сменить пароль</button>
        </div>
    `;
}

// Загружаем контент при загрузке страницы
if (window.location.pathname.endsWith('index.html') || 
    window.location.pathname === '/') {
    window.onload = loadContent;
}

if (window.location.pathname.includes('dashboard.html')) {
    window.onload = function() {
        loadContentList();
    };
}