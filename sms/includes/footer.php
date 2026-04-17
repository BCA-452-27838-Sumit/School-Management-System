</div>
        </main>
    </div>

    <!-- Notification Dropdown (Hidden by default) -->
    <div class="notification-dropdown" id="notificationDropdown" style="display: none; position: fixed; right: 20px; top: 70px; background: white; border-radius: 8px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); min-width: 350px; max-height: 400px; overflow-y: auto; z-index: 1000;">
        <div class="notification-header" style="padding: 15px 20px; border-bottom: 1px solid #e1e8ed; font-weight: 600; color: #2c3e50;">
            Notifications
            <?php if ($unread_count > 0): ?>
                <span class="badge badge-info" style="float: right;"><?php echo $unread_count; ?></span>
            <?php endif; ?>
        </div>
        
        <div class="notification-list">
            <?php
            $announcements = getUserAnnouncements($conn, $_SESSION['user_id'], $role, 5);
            
            if (!empty($announcements)):
                foreach ($announcements as $announcement):
                    // Mark as read
                    markAnnouncementAsRead($conn, $announcement['id'], $_SESSION['user_id']);
                    ?>
                    <div class="notification-item" style="padding: 15px 20px; border-bottom: 1px solid #e1e8ed; cursor: pointer;" onclick="viewAnnouncement(<?php echo $announcement['id']; ?>)">
                        <div class="notification-title" style="font-weight: 600; color: #2c3e50; margin-bottom: 5px;">
                            <?php echo htmlspecialchars($announcement['title']); ?>
                        </div>
                        <div class="notification-message" style="color: #7f8c8d; font-size: 14px; margin-bottom: 5px;">
                            <?php echo htmlspecialchars(substr($announcement['message'], 0, 100)) . (strlen($announcement['message']) > 100 ? '...' : ''); ?>
                        </div>
                        <div class="notification-time" style="color: #95a5a6; font-size: 12px;">
                            <?php echo formatDate($announcement['created_at']); ?>
                        </div>
                    </div>
                    <?php
                endforeach;
            else:
                ?>
                <div class="notification-empty" style="padding: 30px; text-align: center; color: #7f8c8d;">
                    No new notifications
                </div>
                <?php
            endif;
            ?>
        </div>
        
        <?php if (!empty($announcements)): ?>
            <div class="notification-footer" style="padding: 15px 20px; border-top: 1px solid #e1e8ed; text-align: center;">
                <a href="announcements.php" style="color: #667eea; text-decoration: none; font-weight: 600;">View All Announcements</a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Announcement Modal -->
    <div class="modal" id="announcementModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="modalTitle">Announcement Details</h3>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body" id="modalBody">
                <!-- Content will be loaded here -->
            </div>
        </div>
    </div>

    <script src="../js/script.js"></script>
    
    <script>
        // Toggle mobile menu
        document.getElementById('mobileMenuToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('active');
        });

        // Toggle user menu
        function toggleUserMenu() {
            const userMenu = document.getElementById('userMenu');
            const notificationDropdown = document.getElementById('notificationDropdown');
            
            // Close notification dropdown if open
            notificationDropdown.style.display = 'none';
            
            // Toggle user menu
            userMenu.style.display = userMenu.style.display === 'none' ? 'block' : 'none';
        }

        // Toggle notifications
        function toggleNotifications() {
            const notificationDropdown = document.getElementById('notificationDropdown');
            const userMenu = document.getElementById('userMenu');
            
            // Close user menu if open
            userMenu.style.display = 'none';
            
            // Toggle notification dropdown
            notificationDropdown.style.display = notificationDropdown.style.display === 'none' ? 'block' : 'none';
        }

        // View announcement details
        function viewAnnouncement(announcementId) {
            // Close notification dropdown
            document.getElementById('notificationDropdown').style.display = 'none';
            
            // Load announcement details via AJAX
            fetch(`../includes/get_announcement.php?id=${announcementId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('modalTitle').textContent = data.announcement.title;
                        document.getElementById('modalBody').innerHTML = `
                            <div style="margin-bottom: 15px;">
                                <strong>Target:</strong> ${data.announcement.target_role}
                                ${data.announcement.class_name ? ' - ' + data.announcement.class_name : ''}
                            </div>
                            <div style="margin-bottom: 15px;">
                                <strong>Date:</strong> ${data.announcement.created_at}
                            </div>
                            <div style="line-height: 1.6;">
                                ${data.announcement.message.replace(/\n/g, '<br>')}
                            </div>
                        `;
                        document.getElementById('announcementModal').classList.add('active');
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        // Close modal
        function closeModal() {
            document.getElementById('announcementModal').classList.remove('active');
        }

        // Close dropdowns when clicking outside
        document.addEventListener('click', function(event) {
            const userMenu = document.getElementById('userMenu');
            const notificationDropdown = document.getElementById('notificationDropdown');
            const userProfile = document.querySelector('.user-profile');
            const notificationBell = document.querySelector('.notification-bell');
            
            // Close user menu if clicking outside
            if (!userProfile.contains(event.target) && !userMenu.contains(event.target)) {
                userMenu.style.display = 'none';
            }
            
            // Close notification dropdown if clicking outside
            if (!notificationBell.contains(event.target) && !notificationDropdown.contains(event.target)) {
                notificationDropdown.style.display = 'none';
            }
        });

        // Close modal when clicking outside
        document.getElementById('announcementModal').addEventListener('click', function(event) {
            if (event.target === this) {
                closeModal();
            }
        });

        // Auto-refresh notifications every 30 seconds
        setInterval(function() {
            fetch('../includes/check_notifications.php')
                .then(response => response.json())
                .then(data => {
                    if (data.unread_count > 0) {
                        const badge = document.querySelector('.notification-badge');
                        if (badge) {
                            badge.textContent = data.unread_count;
                            badge.style.display = 'flex';
                        } else {
                            const bell = document.querySelector('.notification-bell');
                            bell.innerHTML += '<span class="notification-badge">' + data.unread_count + '</span>';
                        }
                    } else {
                        const badge = document.querySelector('.notification-badge');
                        if (badge) {
                            badge.style.display = 'none';
                        }
                    }
                })
                .catch(error => console.error('Error:', error));
        }, 30000);
    </script>
</body>
</html>
