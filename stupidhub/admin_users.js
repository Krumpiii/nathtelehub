document.addEventListener('DOMContentLoaded', function() {
    // Edit user button handler
    document.querySelectorAll('.user-edit-btn').forEach(function(btn) {
        btn.onclick = function() {
            const row = btn.closest('tr');
            const userId = btn.getAttribute('data-user-id');
            const username = row.children[1].textContent.trim();
            const dbName = row.children[2].textContent.trim();
            const n8nWebhook = row.children[3].textContent.trim();
            document.getElementById('edit_user_id').value = userId;
            document.getElementById('edit_username').value = username;
            document.getElementById('edit_db_name').value = dbName;
            document.getElementById('edit_password').value = '';
            document.getElementById('edit_n8n_webhook').value = n8nWebhook;
            document.getElementById('edit-user-modal').style.display = 'flex';
        };
    });
    // Cancel edit
    document.getElementById('edit-user-cancel').onclick = function() {
        document.getElementById('edit-user-modal').style.display = 'none';
    };
    // Save edit
    document.getElementById('edit-user-form').onsubmit = function(e) {
        e.preventDefault();
        const userId = document.getElementById('edit_user_id').value;
        const username = document.getElementById('edit_username').value;
        const password = document.getElementById('edit_password').value;
        const dbName = document.getElementById('edit_db_name').value;
        const n8nWebhook = document.getElementById('edit_n8n_webhook').value;
        // Do not send is_admin for edit
        fetch('admin_user_edit.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'id=' + encodeURIComponent(userId) +
                  '&username=' + encodeURIComponent(username) +
                  '&password=' + encodeURIComponent(password) +
                  '&db_name=' + encodeURIComponent(dbName) +
                  '&n8n_webhook=' + encodeURIComponent(n8nWebhook)
        }).then(r => r.json()).then(res => {
            if (res.success) {
                location.reload();
            } else {
                alert('Failed to update user: ' + (res.error || 'Unknown error'));
            }
        }).catch(error => {
            console.error('Error updating user:', error);
            alert('Failed to update user: ' + error.message);
        });
    };


    // Delete user button handler
    document.querySelectorAll('.user-delete-btn').forEach(function(btn) {
        btn.onclick = function() {
            const userId = btn.getAttribute('data-user-id');
            if (confirm('Delete this user?')) {
                fetch('admin_user_delete.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'id=' + encodeURIComponent(userId)
                        }).then(r => r.json()).then(res => {
            if (res.success) {
                location.reload();
            } else {
                alert('Failed to delete user: ' + (res.error || 'Unknown error'));
            }
        }).catch(error => {
            console.error('Error deleting user:', error);
            alert('Failed to delete user: ' + error.message);
        });
            }
        };
    });
}); 