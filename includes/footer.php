</div> <!-- Close container -->
<footer class="mt-5 py-3 bg-light text-center">
    <p class="text-muted mb-0">&copy; 2026 Gestionnaire de Tâches</p>
</footer>

<!-- Dark Mode CSS -->
<style>
    body.dark-mode {
        background-color: #1a1a1a;
        color: #e0e0e0;
    }

    body.dark-mode .navbar {
        background: linear-gradient(135deg, #4a5568 0%, #2d3748 100%) !important;
    }

    body.dark-mode .card {
        background-color: #2d2d2d;
        color: #e0e0e0;
        border-color: #444;
    }

    body.dark-mode .list-group-item {
        background-color: #2d2d2d;
        color: #e0e0e0;
        border-color: #444;
    }

    body.dark-mode .table {
        color: #e0e0e0;
    }

    body.dark-mode .form-control,
    body.dark-mode .form-select {
        background-color: #3a3a3a;
        color: #e0e0e0;
        border-color: #555;
    }

    body.dark-mode footer {
        background-color: #2d2d2d !important;
    }

    body.dark-mode .text-muted {
        color: #aaa !important;
    }

    .sortable-ghost {
        opacity: 0.4;
        background-color: #f0f0f0;
    }
    
    .sortable-drag {
        opacity: 0.8;
    }

    .drag-handle {
        cursor: move;
    }
    
    .kanban-task:hover {
        box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        transition: box-shadow 0.2s;
    }
    
    .kanban-column {
        transition: background-color 0.2s;
    }
    
    .kanban-column.sortable-ghost {
        background-color: rgba(0,123,255,0.1);
    }
</style>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Sortable.js for drag & drop -->
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>

<!-- Dark Mode Toggle Script -->
<script>
    // Check localStorage and apply dark mode on page load
    if (localStorage.getItem('darkMode') === 'enabled') {
        document.body.classList.add('dark-mode');
    }

    // Toggle dark mode
    function toggleDarkMode() {
        document.body.classList.toggle('dark-mode');
        if (document.body.classList.contains('dark-mode')) {
            localStorage.setItem('darkMode', 'enabled');
        } else {
            localStorage.setItem('darkMode', 'disabled');
        }
    }
</script>