document.addEventListener('DOMContentLoaded', function() {
    const usersList = document.getElementById('chat-users');
    const chatHistory = document.getElementById('chat-history');
    const chatSendForm = document.getElementById('chat-send-form');
    const chatMessageInput = document.getElementById('chat-message-input');
    const chatActionsBar = document.getElementById('chat-actions-bar');
    const bookingPanel = document.getElementById('booking-panel');
    let currentUserId = null;
    let chatPollInterval = null;
    let isAtBottom = true;

    // Detect scroll position
    chatHistory.addEventListener('scroll', function() {
        isAtBottom = (chatHistory.scrollHeight - chatHistory.scrollTop - chatHistory.clientHeight) < 5;
    });

    // Load user list (returns a promise)
    function loadUsers() {
        return fetch('chat_users.php').then(r => r.json()).then(users => {
            usersList.innerHTML = '';
            if (users.length === 0) {
                usersList.innerHTML = '<div style="color:#888;">No chats yet.</div>';
                return;
            }
            users.forEach(u => {
                const div = document.createElement('div');
                div.className = 'chat-user-item';
                div.setAttribute('data-user-id', u.user_id);
                div.style.display = 'flex';
                div.style.alignItems = 'center';
                div.style.justifyContent = 'space-between';
                div.style.gap = '0.5rem';
                const userLabel = document.createElement('span');
                userLabel.textContent = u.username ? u.username : ('User #' + u.user_id);
                userLabel.style.flex = '1';
                userLabel.style.cursor = 'pointer';
                userLabel.onclick = function() {
                    document.querySelectorAll('.chat-user-item').forEach(e => e.classList.remove('active'));
                    div.classList.add('active');
                    loadChat(u.user_id);
                };
                const delBtn = document.createElement('button');
                delBtn.className = 'user-delete-btn';
                delBtn.setAttribute('data-user-id', u.user_id);
                delBtn.title = 'Delete all chats and bookings for this user';
                delBtn.innerHTML = '<svg width="16" height="16" viewBox="0 0 20 20" fill="none" style="vertical-align:middle;"><path d="M6 8V15M10 8V15M14 8V15M3 5H17M8 5V3H12V5" stroke="#ff3c7e" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
                div.appendChild(userLabel);
                div.appendChild(delBtn);
                usersList.appendChild(div);
            });
        });
    }

    // Load chat for a user
    function loadChat(user_id) {
        currentUserId = user_id;
        chatSendForm.style.display = 'flex';
        if (chatActionsBar) chatActionsBar.style.display = '';
        // Do not clear chatMessageInput here!
        const inputValue = chatMessageInput.value; // Save input value
        fetch('chat_history.php?user_id=' + encodeURIComponent(user_id)).then(r => r.json()).then(data => {
            chatHistory.innerHTML = '';
            if (data.length === 0) {
                chatHistory.innerHTML = '<div style="color:#888;">No messages yet.</div>';
            } else {
                data.forEach(msg => {
                    const isMe = msg.username === window.CURRENT_USERNAME;
                    const sender = isMe ? (msg.username || 'Me') : (msg.username || 'User');
                    const div = document.createElement('div');
                    div.className = 'chat-message' + (isMe ? ' me' : '');
                    if (msg.is_image == 1) {
                        div.innerHTML = `<b>${sender}</b>:<br><img src="${msg.message}" alt="image" style="max-width:220px;border-radius:10px;margin-top:0.3rem;">`;
                    } else {
                        div.innerHTML = `<b>${sender}</b>: ${msg.message}`;
                    }
                    chatHistory.appendChild(div);
                });
            }
            chatHistory.scrollTop = chatHistory.scrollHeight;
            chatMessageInput.value = inputValue;
            // Show booking info for this user_id
            fetch('booking_info.php?user_id=' + encodeURIComponent(user_id)).then(r => r.text()).then(html => {
                let tempDiv = document.createElement('div');
                tempDiv.innerHTML = html;
                let photo = tempDiv.querySelector('img');
                let bookingPanel = document.getElementById('booking-panel');
                let photoPanel = document.getElementById('booking-photo-panel');
                if (photo) {
                    photo.parentNode.removeChild(photo);
                    bookingPanel.innerHTML = tempDiv.innerHTML;
                    photoPanel.innerHTML = '';
                    let photoBox = document.createElement('div');
                    photoBox.style.textAlign = 'center';
                    photoBox.appendChild(photo);
                    photoPanel.appendChild(photoBox);
                    photoPanel.style.display = '';
                } else {
                    bookingPanel.innerHTML = html;
                    photoPanel.innerHTML = '';
                    photoPanel.style.display = 'none';
                }
                bookingPanel.style.display = '';
            });
        });
        // Live update: clear previous interval and start new
        if (chatPollInterval) clearInterval(chatPollInterval);
        chatPollInterval = setInterval(() => {
            // Only poll if chat section is visible
            if (document.getElementById('section-chats').classList.contains('active') && isAtBottom) {
                loadChat(currentUserId);
            }
        }, 2000);
    }

    // Send new chat message
    chatSendForm.onsubmit = function(e) {
        e.preventDefault();
        if (!currentUserId) return;
        const msg = chatMessageInput.value.trim();
        if (!msg) return;
        chatMessageInput.value = '';
        fetch('chat_send.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'user_id=' + encodeURIComponent(currentUserId) +
                  '&message=' + encodeURIComponent(msg) +
                  '&as_admin=1'
        }).then(r => r.json()).then(res => {
            if (res.success) {
                loadUsers().then(() => {
                    loadChat(currentUserId);
                    setTimeout(() => {
                        chatHistory.scrollTop = chatHistory.scrollHeight;
                    }, 100);
                });
            }
        });
    };

    // User delete handler
    usersList.addEventListener('click', function(e) {
        if (e.target.closest('.user-delete-btn')) {
            const btn = e.target.closest('.user-delete-btn');
            const userId = btn.getAttribute('data-user-id');
            if (confirm('Delete all chats and all bookings referenced by this user?')) {
                // First delete all chats for this user
                fetch('user_chats_delete.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'user_id=' + encodeURIComponent(userId)
                }).then(r => r.json()).then(res => {
                    if (res.success) {
                        // Then delete all bookings referenced by this user's chats
                        fetch('user_bookings_delete.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: 'user_id=' + encodeURIComponent(userId)
                        }).then(r2 => r2.json()).then(res2 => {
                            loadUsers();
                            chatHistory.innerHTML = '<div style="color:#888;">No messages yet.</div>';
                        });
                    } else {
                        alert('Failed to delete chats.');
                    }
                });
            }
        }
    });

    // Chat action buttons handler
    document.addEventListener('click', function(e) {
        if (e.target.closest('.chat-action-btn')) {
            const btn = e.target.closest('.chat-action-btn');
            const title = btn.getAttribute('title');
            
            if (title === 'Block User' && currentUserId) {
                if (confirm('Are you sure you want to block this user?')) {
                    fetch('user_block.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: 'user_id=' + encodeURIComponent(currentUserId)
                    }).then(r => r.json()).then(res => {
                        if (res.success) {
                            alert('User blocked successfully');
                        } else {
                            alert('Failed to block user: ' + (res.error || 'Unknown error'));
                        }
                    }).catch(err => {
                        alert('Error blocking user: ' + err.message);
                    });
                }
            } else if (title === 'Unblock User' && currentUserId) {
                if (confirm('Are you sure you want to unblock this user?')) {
                    fetch('user_unblock.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: 'user_id=' + encodeURIComponent(currentUserId)
                    }).then(r => r.json()).then(res => {
                        if (res.success) {
                            alert('User unblocked successfully');
                        } else {
                            alert('Failed to unblock user: ' + (res.error || 'Unknown error'));
                        }
                    }).catch(err => {
                        alert('Error unblocking user: ' + err.message);
                    });
                }
            } else if (title === 'Ping User' && currentUserId) {
                if (confirm('Send ping to this user?')) {
                    fetch('user_ping.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: 'user_id=' + encodeURIComponent(currentUserId)
                    }).then(r => r.json()).then(res => {
                        if (res.success) {
                            alert('Ping sent successfully');
                        } else {
                            alert('Failed to send ping: ' + (res.error || 'Unknown error'));
                        }
                    }).catch(err => {
                        alert('Error sending ping: ' + err.message);
                    });
                }
            } else if (title === 'Payment' && currentUserId) {
                openBalanceModal(currentUserId);
            }
        }
    });

    // When switching users or sections, clear the interval
    // Remove nav-chats and nav-bookings click handlers from this file if present
    // Navigation is handled in scripts.js

    loadUsers();
    // Hide actions bar initially if present
    if (chatActionsBar) chatActionsBar.style.display = 'none';

    // Balance Modal Functions
    function openBalanceModal(userId) {
        const modal = document.getElementById('balance-modal');
        const currentBalanceEl = document.getElementById('current-balance');
        
        // Show modal
        modal.style.display = 'flex';
        
        // Load current balance
        currentBalanceEl.textContent = 'Loading...';
        fetch('get_user_balance.php?user_id=' + encodeURIComponent(userId))
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    currentBalanceEl.textContent = '$' + res.balance.toFixed(2);
                } else {
                    currentBalanceEl.textContent = 'Error loading balance';
                }
            })
            .catch(err => {
                currentBalanceEl.textContent = 'Error loading balance';
            });
        
        // Set up modal event handlers
        setupBalanceModalHandlers(userId);
    }
    
    function setupBalanceModalHandlers(userId) {
        const modal = document.getElementById('balance-modal');
        const closeBtn = document.getElementById('close-balance-modal');
        const addBtn = document.getElementById('add-balance-btn');
        const removeBtn = document.getElementById('remove-balance-btn');
        const currentBalanceEl = document.getElementById('current-balance');
        
        // Close modal handlers
        closeBtn.onclick = () => modal.style.display = 'none';
        modal.onclick = (e) => {
            if (e.target === modal) modal.style.display = 'none';
        };
        
        // Add balance handler
        addBtn.onclick = () => {
            const amount = prompt('Enter amount to add:');
            if (amount && !isNaN(amount) && parseFloat(amount) > 0) {
                updateBalance(userId, parseFloat(amount), 'add', currentBalanceEl);
            }
        };
        
        // Remove balance handler
        removeBtn.onclick = () => {
            const amount = prompt('Enter amount to remove:');
            if (amount && !isNaN(amount) && parseFloat(amount) > 0) {
                updateBalance(userId, parseFloat(amount), 'remove', currentBalanceEl);
            }
        };
    }
    
    function updateBalance(userId, amount, action, balanceEl) {
        balanceEl.textContent = 'Updating...';
        
        fetch('update_user_balance.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'user_id=' + encodeURIComponent(userId) + 
                  '&amount=' + encodeURIComponent(amount) + 
                  '&action=' + encodeURIComponent(action)
        }).then(r => r.json()).then(res => {
            if (res.success) {
                balanceEl.textContent = '$' + res.new_balance.toFixed(2);
                alert('Balance updated successfully!');
            } else {
                balanceEl.textContent = 'Error updating balance';
                alert('Failed to update balance: ' + (res.error || 'Unknown error'));
            }
        }).catch(err => {
            balanceEl.textContent = 'Error updating balance';
            alert('Error updating balance: ' + err.message);
        });
    }
}); 