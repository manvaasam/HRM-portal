<?php
// includes/footer.php - Reusable footer
?>
            </div><!-- end content-wrapper -->
        </div><!-- end main-content -->
    </div><!-- end wrapper -->

    <div class="cursor-follower"></div>

    <script src="<?= url('assets/js/main.js') ?>"></script>
    <script src="<?= url('assets/js/cursor.js') ?>"></script>
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() {
            // Apply pagination to all major tables, excluding small dashboard widget tables
            $('table').each(function() {
                // Skip tables that we don't want auto-initialized
                if ($(this).hasClass('no-auto-dt') || $(this).closest('.no-auto-dt').length) return;
                // Skip tables with colspan rows (breaks column count detection)
                if ($(this).find('tbody tr td[colspan]').length) return;
                
                // Only apply if it has more than 1 data row, and is not inside a dashboard grid
                var dataRows = $(this).find('tbody tr').not('.empty-row').length;
                if (!$(this).closest('.hub-grid').length && dataRows >= 1) {
                    // Check if it's already initialized to prevent errors
                    if (!$.fn.DataTable.isDataTable(this)) {
                        $(this).DataTable({
                            "pageLength": 10,
                            "lengthMenu": [[5, 10, 25, 50, -1], [5, 10, 25, 50, "All"]],
                            "language": {
                                "search": "",
                                "searchPlaceholder": "Search..."
                            },
                            "autoWidth": false,
                            "ordering": true
                        });
                    }
                }
            });
        });
    </script>
</body>
</html>
