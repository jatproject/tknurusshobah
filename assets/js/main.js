/* assets/js/main.js */
/* Main JavaScript for TK Nurusshobah Attendance System */

document.addEventListener('DOMContentLoaded', function () {
  // 1. Sidebar Toggle on Mobile
  const toggleBtn = document.getElementById('toggleSidebar');
  const sidebar = document.querySelector('.sidebar');
  
  if (toggleBtn && sidebar) {
    toggleBtn.addEventListener('click', function () {
      sidebar.classList.toggle('show');
    });

    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function (e) {
      if (window.innerWidth <= 768) {
        if (!sidebar.contains(e.target) && !toggleBtn.contains(e.target)) {
          sidebar.classList.remove('show');
        }
      }
    });
  }

  // 2. Set All Status to "Hadir" in Attendance Form
  const setAllHadirBtn = document.getElementById('setAllHadirBtn');
  if (setAllHadirBtn) {
    setAllHadirBtn.addEventListener('click', function () {
      const hadirRadios = document.querySelectorAll('input[type="radio"][value="hadir"]');
      hadirRadios.forEach(radio => {
        radio.checked = true;
      });
    });
  }

  // 3. Table Client-Side Live Search
  const tableSearchInput = document.getElementById('tableSearchInput');
  const searchableTable = document.querySelector('.searchable-table');
  
  if (tableSearchInput && searchableTable) {
    tableSearchInput.addEventListener('keyup', function () {
      const filter = tableSearchInput.value.toLowerCase();
      const rows = searchableTable.querySelectorAll('tbody tr');
      
      rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        if (text.includes(filter)) {
          row.style.display = '';
        } else {
          row.style.display = 'none';
        }
      });
    });
  }

  // 4. Auto-dismiss alerts after 5 seconds
  const alerts = document.querySelectorAll('.alert');
  alerts.forEach(alert => {
    setTimeout(() => {
      alert.style.opacity = '0';
      alert.style.transition = 'opacity 0.5s ease';
      setTimeout(() => alert.remove(), 500);
    }, 5000);
  });
});

/**
 * Confirm delete helper
 */
function confirmDelete(message) {
  return confirm(message || 'Apakah Anda yakin ingin menghapus data ini?');
}
