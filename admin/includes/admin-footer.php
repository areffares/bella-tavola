<?php
/**
 * Bella Tavola - Admin page footer
 * File: admin/includes/admin-footer.php
 */

declare(strict_types=1);
?>
        </main>
    </div>
</div>

<script>
/* Mobile sidebar: open, close (button, backdrop, Esc) */
(function () {
    'use strict';
    var sidebar  = document.getElementById('admin-sidebar');
    var toggle   = document.querySelector('.admin-toggle');
    var backdrop = document.querySelector('.admin-backdrop');
    if (!sidebar || !toggle || !backdrop) { return; }

    function setOpen(open) {
        sidebar.classList.toggle('is-open', open);
        backdrop.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', String(open));
    }

    toggle.addEventListener('click', function () { setOpen(!sidebar.classList.contains('is-open')); });
    backdrop.addEventListener('click', function () { setOpen(false); });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') { setOpen(false); }
    });
})();
</script>
</body>
</html>