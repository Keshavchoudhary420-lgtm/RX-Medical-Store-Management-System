(function () {
    var themeKey = 'medical_store_theme';
    var collapsedKey = 'medical_store_sidebar_collapsed';

    function storedTheme() {
        return localStorage.getItem(themeKey) || 'light';
    }

    function applyTheme(theme) {
        document.documentElement.setAttribute('data-bs-theme', theme);
        document.body.classList.toggle('theme-dark', theme === 'dark');
        document.querySelectorAll('[data-theme-icon]').forEach(function (icon) {
            icon.className = theme === 'dark' ? 'bi bi-sun' : 'bi bi-moon-stars';
        });
        document.querySelectorAll('[data-theme-label]').forEach(function (label) {
            label.textContent = theme === 'dark' ? 'Light Mode' : 'Dark Mode';
        });
        if (window.Chart) {
            updateChartTheme();
        }
    }

    function updateChartTheme() {
        var isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        Chart.defaults.color = isDark ? '#cbd5e1' : '#475569';
        Chart.defaults.borderColor = isDark ? '#263244' : '#e2e8f0';
        Object.keys(Chart.instances || {}).forEach(function (key) {
            Chart.instances[key].update();
        });
    }

    applyTheme(storedTheme());

    document.addEventListener('DOMContentLoaded', function () {
        var collapseButton = document.getElementById('sidebarCollapseBtn');
        if (localStorage.getItem(collapsedKey) === '1') {
            document.body.classList.add('sidebar-collapsed');
        }

        if (collapseButton) {
            collapseButton.addEventListener('click', function () {
                document.body.classList.toggle('sidebar-collapsed');
                localStorage.setItem(
                    collapsedKey,
                    document.body.classList.contains('sidebar-collapsed') ? '1' : '0'
                );
            });
        }

        document.querySelectorAll('.app-sidebar [data-bs-toggle="collapse"]').forEach(function (toggle) {
            toggle.addEventListener('click', function () {
                if (!document.body.classList.contains('sidebar-collapsed')) {
                    return;
                }

                document.body.classList.remove('sidebar-collapsed');
                localStorage.setItem(collapsedKey, '0');
            });
        });

        document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
            button.addEventListener('click', function () {
                var next = storedTheme() === 'dark' ? 'light' : 'dark';
                localStorage.setItem(themeKey, next);
                applyTheme(next);
            });
        });

        document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
            button.addEventListener('click', function () {
                var target = document.querySelector(button.getAttribute('data-password-toggle'));
                if (!target) return;
                var show = target.getAttribute('type') === 'password';
                target.setAttribute('type', show ? 'text' : 'password');
                button.innerHTML = show ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
                button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            });
        });

        document.querySelectorAll('.needs-validation').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            });
        });

        var notificationButton = document.getElementById('notificationBell');
        if (notificationButton) {
            notificationButton.addEventListener('click', function () {
                document.querySelectorAll('[data-notification-counter]').forEach(function (counter) {
                    counter.textContent = '0';
                    counter.classList.add('d-none');
                });
            });
        }

        initEnhancedTables();
    });

    function initEnhancedTables() {
        if (!window.jQuery || !jQuery.fn.DataTable) {
            return;
        }

        jQuery('.table-enhanced').each(function () {
            var table = jQuery(this);
            var title = table.data('export-title') || document.title || 'Medical Store';

            if (jQuery.fn.DataTable.isDataTable(this)) {
                return;
            }

            table.DataTable({
                responsive: true,
                pageLength: 10,
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
                order: [],
                language: {
                    search: '',
                    searchPlaceholder: 'Search table...',
                    lengthMenu: 'Show _MENU_ rows',
                    emptyTable: 'No records available'
                },
                layout: {
                    topStart: {
                        buttons: [
                            {
                                extend: 'excelHtml5',
                                text: '<i class="bi bi-file-earmark-excel me-1"></i>Excel',
                                className: 'btn btn-sm btn-outline-success',
                                title: title,
                                exportOptions: { columns: ':not(.no-export)' }
                            },
                            {
                                extend: 'pdfHtml5',
                                text: '<i class="bi bi-file-earmark-pdf me-1"></i>PDF',
                                className: 'btn btn-sm btn-outline-danger',
                                title: title,
                                orientation: 'landscape',
                                pageSize: 'A4',
                                exportOptions: { columns: ':not(.no-export)' }
                            },
                            {
                                extend: 'print',
                                text: '<i class="bi bi-printer me-1"></i>Print',
                                className: 'btn btn-sm btn-outline-secondary',
                                title: title,
                                exportOptions: { columns: ':not(.no-export)' }
                            },
                            {
                                text: '<i class="bi bi-arrow-clockwise me-1"></i>Refresh',
                                className: 'btn btn-sm btn-outline-primary',
                                action: function () {
                                    window.location.reload();
                                }
                            }
                        ]
                    },
                    topEnd: 'search',
                    bottomStart: 'info',
                    bottomEnd: 'paging'
                },
                initComplete: function () {
                    var api = this.api();
                    var statusIndex = -1;

                    api.columns().every(function (index) {
                        var headerText = jQuery(this.header()).text().trim().toLowerCase();
                        if (headerText === 'status') {
                            statusIndex = index;
                        }
                    });

                    if (statusIndex === -1) {
                        return;
                    }

                    var wrapper = jQuery(api.table().container());
                    var filter = jQuery('<select class="form-select form-select-sm w-auto ms-2"><option value="">All Status</option></select>');

                    api.column(statusIndex).data().unique().sort().each(function (value) {
                        var text = jQuery('<div>').html(value).text().trim();
                        if (text !== '') {
                            filter.append('<option value="' + text + '">' + text + '</option>');
                        }
                    });

                    filter.on('change', function () {
                        api.column(statusIndex).search(this.value).draw();
                    });

                    wrapper.find('.dt-search').addClass('d-flex align-items-center justify-content-end flex-wrap gap-2').append(filter);
                }
            });
        });
    }
})();
