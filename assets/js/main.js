$(document).ready(function() {
    // Add page loader to body if not exists
    if ($('#page-loader').length === 0) {
        $('body').append('<div id="page-loader"></div>');
    }

    // Initial page load animation
    $('.main-content').addClass('content-fade-in');

    // Sidebar Toggle Click Handler
    $(document).on('click', '#sidebarToggle', function() {
        toggleSidebar();
    });

    // Global AJAX Navigation
    $(document).on('click', 'a', function(e) {
        const href = $(this).attr('href');
        const target = $(this).attr('target');
        
        // Skip external, hash, javascript, or logout links
        if (!href || href === '#' || href.startsWith('javascript:') || href.includes('logout') || target === '_blank' || href.startsWith('http')) {
            return;
        }

        // Only intercept internal links that stay within the app structure
        e.preventDefault();
        loadPage(href);
    });

    // Handle Browser Back/Forward
    window.onpopstate = function() {
        loadPage(window.location.pathname + window.location.search, false);
    };

    // Sidebar — restore scroll position
    const sidebarNav = document.querySelector('.sidebar-nav');
    if (sidebarNav) {
        const savedScrollPos = localStorage.getItem('sidebar_scroll');
        if (savedScrollPos) {
            sidebarNav.scrollTop = parseInt(savedScrollPos, 10) || 0;
        }

        let scrollSaveTimer;
        sidebarNav.addEventListener('scroll', function() {
            clearTimeout(scrollSaveTimer);
            scrollSaveTimer = setTimeout(function() {
                localStorage.setItem('sidebar_scroll', String(sidebarNav.scrollTop));
            }, 150);
        }, { passive: true });
    }
});

function loadPage(url, pushState = true) {
    const loader = $('#page-loader');
    const content = $('.main-content');
    
    loader.css({width: '0%', opacity: '1'}).show();
    content.addClass('loading');
    
    // Animate loader to 30% immediately
    loader.animate({width: '30%'}, 200);

    $.ajax({
        url: url,
        success: function(response) {
            loader.animate({width: '100%'}, 300, function() {
                $(this).fadeOut(400);
            });

            // Extract main content from response
            const newContent = $(response).find('.main-content').html();
            const newTitle = $(response).filter('title').text() || $(response).find('title').text();
            
            if (newContent) {
                content.html(newContent).removeClass('loading').removeClass('content-fade-in');
                
                // Trigger reflow for animation
                void content[0].offsetWidth; 
                content.addClass('content-fade-in');
                
                if (newTitle) document.title = newTitle;
                if (pushState) window.history.pushState({}, '', url);

                // Re-initialize dynamic components
                initPlugins();
                updateSidebarActive(url);
            } else {
                window.location.href = url; // Fallback
            }
        },
        error: function() {
            window.location.href = url; // Fallback
        }
    });
}

function initPlugins() {
    // Re-init DataTables
    $('table').each(function() {
        if ($(this).hasClass('no-auto-dt') || $(this).closest('.no-auto-dt').length) return;
        if ($(this).find('tbody tr td[colspan]').length) return;
        
        if (!$.fn.DataTable.isDataTable(this)) {
            $(this).DataTable({
                "pageLength": 10,
                "lengthMenu": [[5, 10, 25, 50, -1], [5, 10, 25, 50, "All"]],
                "language": { "search": "", "searchPlaceholder": "Search..." },
                "autoWidth": false,
                "ordering": true
            });
        }
    });
}

function updateSidebarActive(url) {
    $('.sidebar-menu a').removeClass('active');
    // Simple path matching
    const path = url.split('?')[0].replace(/\/$/, '');
    $('.sidebar-menu a').each(function() {
        const linkHref = $(this).attr('href').replace(/\/$/, '');
        if (path.includes(linkHref) && linkHref !== '' && linkHref !== '/') {
            $(this).addClass('active');
        }
    });
}

function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    const main = document.querySelector('.main-content');
    if (!sidebar) return;

    if (window.innerWidth <= 768) {
        sidebar.classList.toggle('mobile-active');
        const overlay = document.getElementById('mobileOverlay');
        if (overlay) {
            overlay.style.display = sidebar.classList.contains('mobile-active') ? 'block' : 'none';
        }
    } else {
        sidebar.classList.toggle('active');
        if (main) main.classList.toggle('collapsed');
    }
}

function openModal(id) {
    $(`#${id}`).addClass('active');
    $('body').css('overflow', 'hidden');
}

function closeModal(id) {
    $(`#${id}`).removeClass('active');
    $('body').css('overflow', 'auto');
}

function showToast(message, type = 'success') {
    const toastContainer = $('#toastContainer');
    if (toastContainer.length === 0) {
        $('body').append('<div id="toastContainer" style="position:fixed; top:20px; right:20px; z-index:9999;"></div>');
    }
    
    const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
    const toastHtml = `
        <div class="toast toast-${type}">
            <i class="fas ${icon}"></i>
            <span>${message}</span>
        </div>
    `;
    
    const toast = $(toastHtml).appendTo('#toastContainer');
    setTimeout(function() {
        toast.fadeOut(300, function() { $(this).remove(); });
    }, 3000);
}
