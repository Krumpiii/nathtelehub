document.addEventListener('DOMContentLoaded', function() {
    // Define functions first
    function setActive(id) {
        document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
        const targetSection = document.getElementById(id);
        if (targetSection) {
            targetSection.classList.add('active');
        }
    }
    
    function setNavActive(navId) {
        document.querySelectorAll('.sidebar ul li a').forEach(a => a.classList.remove('active'));
        document.getElementById(navId).classList.add('active');
    }
    
    function setMobileNavActive(navId) {
        document.querySelectorAll('.mobile-nav ul li a').forEach(a => a.classList.remove('active'));
        const activeLink = document.getElementById(navId);
        if (activeLink) {
            activeLink.classList.add('active');
        }
    }
    
    function fadeIn(el) {
        el.style.opacity = 0;
        el.style.transition = 'opacity 0.5s';
        setTimeout(() => { el.style.opacity = 1; }, 10);
    }
    
    function loadBookings() {
        fetch('bookings.php').then(r => r.text()).then(html => {
            document.getElementById('bookings-list').innerHTML = html;
            fadeIn(document.getElementById('bookings-list'));
        });
    }
    
    // Mobile navigation now handled by PHP - no JavaScript needed
    
    // Sidebar navigation
    document.getElementById('nav-chats').onclick = function() {
        setActive('section-chats');
        setNavActive('nav-chats');
    };
    document.getElementById('nav-bookings').onclick = function() {
        setActive('section-bookings');
        setNavActive('nav-bookings');
        loadBookings(); // Ensure bookings load when switching tab
    };
    // Load chats
    if (document.getElementById('chats-list')) loadChats && loadChats();
    // Load bookings on page load (optional)
    if (document.getElementById('bookings-list')) loadBookings && loadBookings();
    // Delegate chat link click
    document.body.addEventListener('click', function(e) {
        if (e.target.classList.contains('chat-link')) {
            const bookingId = e.target.getAttribute('data-booking');
            setActive('section-bookings');
            setNavActive('nav-bookings');
            loadBookings(); // Ensure bookings are loaded if not already
            // Scroll to booking
            setTimeout(() => {
                const bookingEl = document.getElementById('booking-' + bookingId);
                if (bookingEl) {
                    bookingEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    bookingEl.classList.add('highlight');
                    setTimeout(() => bookingEl.classList.remove('highlight'), 1500);
                }
            }, 300);
        }
    });
    // Booking delete handler
    document.body.addEventListener('click', function(e) {
        if (e.target.closest('.booking-delete-btn')) {
            const btn = e.target.closest('.booking-delete-btn');
            const bookingId = btn.getAttribute('data-booking-id');
            if (confirm('Are you sure you want to delete this booking and all related chats?')) {
                fetch('booking_delete.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'booking_id=' + encodeURIComponent(bookingId)
                }).then(r => r.json()).then(res => {
                    if (res.success) {
                        if (typeof loadBookings === 'function') loadBookings();
                        if (typeof loadChats === 'function') loadChats();
                    } else {
                        alert('Failed to delete booking.');
                    }
                });
            }
        }
    });
    // Chat delete handler
    document.body.addEventListener('click', function(e) {
        if (e.target.closest('.chat-delete-btn')) {
            const btn = e.target.closest('.chat-delete-btn');
            const chatId = btn.getAttribute('data-chat-id');
            if (confirm('Delete this chat message?')) {
                fetch('chat_delete.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'chat_id=' + encodeURIComponent(chatId)
                }).then(r => r.json()).then(res => {
                    if (res.success) {
                        if (typeof loadChats === 'function') loadChats();
                    } else {
                        alert('Failed to delete chat.');
                    }
                });
            }
        }
    });
    // Booking 'View Chat' button handler
    document.body.addEventListener('click', function(e) {
        const btn = e.target.closest('.booking-view-chat-btn');
        if (btn) {
            const userId = btn.getAttribute('data-user-id');
            setActive('section-chats');
            setNavActive('nav-chats');
            // Wait for users to load, then select the user
            setTimeout(() => {
                const userItems = document.querySelectorAll('.chat-user-item');
                let found = false;
                userItems.forEach(item => {
                    if (item.getAttribute('data-user-id') === userId) {
                        item.classList.add('active');
                        item.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        found = true;
                        item.querySelector('span').click();
                    } else {
                        item.classList.remove('active');
                    }
                });
                if (!found) {
                    alert('User for this booking not found in chat list.');
                }
            }, 200);
        }
    });
}); 