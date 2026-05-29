/**
 * Modern Professional Mouse Pointer Logic
 * Uses requestAnimationFrame for performance and smooth easing
 */

document.addEventListener('DOMContentLoaded', () => {
    const follower = document.querySelector('.cursor-follower');
    if (!follower) return;

    let mouseX = 0;
    let mouseY = 0;
    let followerX = 0;
    let followerY = 0;
    
    // Easing factor (0.08 to 0.12 for professional feel)
    const easing = 0.1;

    // Track mouse movement
    window.addEventListener('mousemove', (e) => {
        mouseX = e.clientX;
        mouseY = e.clientY;
    });

    // Smooth animation loop
    function animate() {
        // Calculate distance to move
        const dx = mouseX - followerX;
        const dy = mouseY - followerY;

        // Apply easing
        followerX += dx * easing;
        followerY += dy * easing;

        // Update position
        follower.style.left = `${followerX}px`;
        follower.style.top = `${followerY}px`;

        requestAnimationFrame(animate);
    }

    // Start animation
    animate();

    // Hover detection for interactive elements
    const interactiveSelectors = [
        'button',
        'a',
        '.btn',
        '.card',
        '.sidebar-menu li',
        '.nav-user',
        '.notifications',
        '.nav-attendance',
        '[role="button"]',
        '.dataTables_paginate .paginate_button',
        '.stat-card'
    ];

    function addHoverListeners() {
        document.querySelectorAll(interactiveSelectors.join(',')).forEach(el => {
            el.addEventListener('mouseenter', () => {
                follower.classList.add('cursor-hover');
            });
            el.addEventListener('mouseleave', () => {
                follower.classList.remove('cursor-hover');
            });
        });
    }

    // Initial listeners
    addHoverListeners();

    // Re-apply listeners when content changes (useful for AJAX-loaded tables/cards)
    const observer = new MutationObserver((mutations) => {
        addHoverListeners();
    });

    observer.observe(document.body, {
        childList: true,
        subtree: true
    });

    // Handle visibility when mouse leaves window
    document.addEventListener('mouseleave', () => {
        follower.style.opacity = '0';
    });
    document.addEventListener('mouseenter', () => {
        follower.style.opacity = '1';
    });
});
