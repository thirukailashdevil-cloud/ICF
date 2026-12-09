document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var message = form.getAttribute('data-confirm') || 'Are you sure?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    var modal = document.getElementById('add-staff-modal');
    var openBtn = document.getElementById('open-add-staff-btn');
    var closeBtn = document.getElementById('close-add-staff-btn');
    var cancelBtn = document.getElementById('cancel-add-staff-btn');
    var nameInput = document.getElementById('full_name');
    if (!modal || !openBtn) {
        return;
    }

    function openModal() {
        modal.hidden = false;
        modal.classList.add('is-open');
        if (nameInput) {
            nameInput.focus();
        }
    }

    function closeModal() {
        modal.classList.remove('is-open');
        modal.hidden = true;
    }

    openBtn.addEventListener('click', function (event) {
        event.preventDefault();
        openModal();
    });

    if (closeBtn) {
        closeBtn.addEventListener('click', closeModal);
    }
    if (cancelBtn) {
        cancelBtn.addEventListener('click', closeModal);
    }

    modal.addEventListener('click', function (event) {
        if (event.target === modal) {
            closeModal();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !modal.hidden) {
            closeModal();
        }
    });
});
