// Mobile menu toggle
const hamburger = document.querySelector('.hamburger');
const navLinks = document.querySelector('.nav-links');

if (hamburger && navLinks) {
  hamburger.addEventListener('click', () => {
    navLinks.classList.toggle('active');
    hamburger.classList.toggle('active');
  });
}

// Tab functionality for rankings
function openTab(evt, tabName) {
    const tabContents = document.querySelectorAll('.tab-content');
    const tabButtons = document.querySelectorAll('.tab-button');

    tabContents.forEach(content => content.classList.remove('active'));
    tabButtons.forEach(button => button.classList.remove('active'));

    document.getElementById(tabName).classList.add('active');
    evt.currentTarget.classList.add('active');
}

// Superuser menu toggle
function toggleSuperuserMenu() {
    const menu = document.getElementById('superuserMenu');
    menu.classList.toggle('active');
}

// Admin menu toggle
function toggleAdminMenu() {
    const menu = document.getElementById('adminMenu');
    menu.classList.toggle('active');
}

// Confirm delete all points action
function confirmDeleteAllPoints() {
    if (confirm('Are you sure you want to delete ALL points and reset ALL rankings? This action cannot be undone!')) {
        window.location.href = 'superuser.php?action=delete_all_points';
    }
}

// Close menus when clicking outside
document.addEventListener('click', function(event) {
    const superuserMenu = document.getElementById('superuserMenu');
    const superuserLink = event.target.closest('.superuser');
    const adminMenu = document.getElementById('adminMenu');
    const adminLink = event.target.closest('.admin');
    
    if (!superuserLink && superuserMenu) {
        superuserMenu.classList.remove('active');
    }
    if (!adminLink && adminMenu) {
        adminMenu.classList.remove('active');
    }
});

// Delete all points confirmation
function confirmDeleteAllPoints() {
    if (confirm('Are you sure you want to delete ALL points and reset ALL rankings? This action cannot be undone!')) {
        if (confirm('This will reset all player rankings to zero. Are you absolutely sure?')) {
            // Redirect to delete all points action
            window.location.href = 'superuser.php?action=delete_all_points';
        }
    }
}
