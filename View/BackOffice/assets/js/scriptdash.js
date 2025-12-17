(function ($) {
    "use strict";

    // Spinner
    var spinner = function () {
        setTimeout(function () {
            if ($('#spinner').length > 0) {
                $('#spinner').removeClass('show');
            }
        }, 1);
    };
    spinner();
    
    // Back to top button
    $(window).scroll(function () {
        if ($(this).scrollTop() > 300) {
            $('.back-to-top').fadeIn('slow');
        } else {
            $('.back-to-top').fadeOut('slow');
        }
    });
    $('.back-to-top').click(function () {
        $('html, body').animate({scrollTop: 0}, 1500, 'easeInOutExpo');
        return false;
    });

    // Sidebar Toggler
    $('.sidebar-toggler').click(function () {
        $('.sidebar, .content').toggleClass("open");
        return false;
    });

    // Progress Bar
    $('.pg-bar').waypoint(function () {
        $('.progress .progress-bar').each(function () {
            $(this).css("width", $(this).attr("aria-valuenow") + '%');
        });
    }, {offset: '80%'});

    // Fonction pour voir les détails du post
    window.viewPost = function(id, title, content, createdAt) {
        const modalContent = document.getElementById('modalContent');
        modalContent.innerHTML = `
            <div class="post-details">
                <div class="mb-3">
                    <strong>ID:</strong> ${id}
                </div>
                <div class="mb-3">
                    <strong>Titre:</strong> ${title}
                </div>
                <div class="mb-3">
                    <strong>Contenu:</strong> 
                    <div class="mt-2 p-3 bg-dark rounded">${content}</div>
                </div>
                <div class="mb-3">
                    <strong>Date de création:</strong> ${createdAt}
                </div>
            </div>
        `;
        
        // Afficher la modal Bootstrap
        const modal = new bootstrap.Modal(document.getElementById('postModal'));
        modal.show();
    };

})(jQuery);