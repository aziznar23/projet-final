// JavaScript Document

/*

TemplateMo 596 Electric Xtra

https://templatemo.com/tm-596-electric-xtra

*/

// ===== FONCTIONNALITÉS DES COMMENTAIRES =====

// Fonction pour basculer l'affichage des commentaires
function toggleComments(postId) {
    console.log('🔄 Toggle comments pour post:', postId);
    
    const commentsSection = document.getElementById('comments-' + postId);
    const button = document.querySelector(`.btn-toggle-comments[data-post-id="${postId}"]`);
    
    if (!commentsSection || !button) {
        console.error('❌ Section ou bouton non trouvé');
        return;
    }
    
    if (commentsSection.style.display === 'none' || getComputedStyle(commentsSection).display === 'none') {
        // Afficher les commentaires
        commentsSection.style.display = 'block';
        commentsSection.classList.add('active');
        button.textContent = 'Masquer les commentaires';
        button.classList.add('active');
        console.log('📗 Commentaires affichés');
    } else {
        // Masquer les commentaires
        commentsSection.style.display = 'none';
        commentsSection.classList.remove('active');
        button.textContent = 'Voir commentaires';
        button.classList.remove('active');
        console.log('📕 Commentaires masqués');
    }
}

// ===== FONCTIONNALITÉS DES RÉPONSES =====

// Fonction pour basculer l'affichage des réponses
function toggleReplies(commentId) {
    console.log('🔄 Toggle réponses pour comment:', commentId);
    
    const repliesSection = document.getElementById('replies-' + commentId);
    const button = document.querySelector(`.btn-toggle-replies[onclick="toggleReplies(${commentId})"]`);
    
    if (!repliesSection || !button) {
        console.error('❌ Section ou bouton de réponses non trouvé');
        return;
    }
    
    if (repliesSection.style.display === 'none' || getComputedStyle(repliesSection).display === 'none') {
        // Afficher les réponses
        repliesSection.style.display = 'block';
        button.textContent = 'Masquer réponses';
        button.classList.add('active');
        console.log('📗 Réponses affichées');
    } else {
        // Masquer les réponses
        repliesSection.style.display = 'none';
        button.textContent = 'Voir réponses';
        button.classList.remove('active');
        console.log('📕 Réponses masquées');
    }
}

// Afficher/Masquer le formulaire de réponse
function toggleReplyForm(commentId) {
    console.log('🔄 Toggle reply form pour comment:', commentId);
    
    const replyForm = document.getElementById('reply-form-' + commentId);
    const replyButton = document.querySelector(`.btn-reply[onclick="toggleReplyForm(${commentId})"]`);
    
    if (!replyForm) {
        console.error('❌ Formulaire de réponse non trouvé');
        return;
    }
    
    if (replyForm.style.display === 'none' || getComputedStyle(replyForm).display === 'none') {
        // Afficher le formulaire
        replyForm.style.display = 'block';
        if (replyButton) {
            replyButton.textContent = 'Annuler';
            replyButton.classList.add('active');
        }
        console.log('📗 Formulaire de réponse affiché');
        
        // Initialiser le contrôle de saisie
        const textarea = replyForm.querySelector('textarea');
        if (textarea) {
            validateCommentField(textarea);
            setTimeout(() => {
                textarea.focus();
            }, 100);
        }
    } else {
        // Masquer le formulaire
        replyForm.style.display = 'none';
        if (replyButton) {
            replyButton.textContent = 'Répondre';
            replyButton.classList.remove('active');
        }
        console.log('📕 Formulaire de réponse masqué');
    }
}

// ===== CONTRÔLE DE SAISIE VISIBLE =====

// Validation pour le champ de commentaire
function validateCommentField(textarea) {
    const value = textarea.value.trim();
    const charCounter = textarea.parentNode.querySelector('.char-counter');
    const minLength = 2;
    const maxLength = 500;
    
    // Mettre à jour le compteur
    if (charCounter) {
        charCounter.textContent = `${value.length}/${maxLength} caractères`;
        
        // Changer la couleur selon le nombre de caractères
        if (value.length === 0) {
            charCounter.className = 'char-counter';
            charCounter.innerHTML = `${value.length}/${maxLength} caractères - <em>Obligatoire</em>`;
        } else if (value.length < minLength) {
            charCounter.className = 'char-counter error';
            charCounter.innerHTML = `${value.length}/${maxLength} caractères - <strong>Trop court! (min ${minLength})</strong>`;
        } else if (value.length > maxLength) {
            charCounter.className = 'char-counter error';
            charCounter.innerHTML = `${value.length}/${maxLength} caractères - <strong>Trop long! (max ${maxLength})</strong>`;
        } else {
            charCounter.className = 'char-counter success';
            charCounter.innerHTML = `${value.length}/${maxLength} caractères - <strong>✓ Valide</strong>`;
        }
    }
    
    // Changer la bordure du textarea
    if (value.length === 0) {
        textarea.classList.remove('error', 'success');
    } else if (value.length < minLength || value.length > maxLength) {
        textarea.classList.add('error');
        textarea.classList.remove('success');
    } else {
        textarea.classList.add('success');
        textarea.classList.remove('error');
    }
    
    return value.length >= minLength && value.length <= maxLength;
}

// Validation pour le formulaire "Ajouter un commentaire"
function validateAddComment(form) {
    const textarea = form.querySelector('textarea[name="content"]');
    const value = textarea.value.trim();
    const minLength = 2;
    const maxLength = 500;
    
    if (value.length < minLength) {
        alert('❌ Le commentaire doit contenir au moins ' + minLength + ' caractères');
        textarea.focus();
        return false;
    }
    
    if (value.length > maxLength) {
        alert('❌ Le commentaire ne peut pas dépasser ' + maxLength + ' caractères');
        textarea.focus();
        return false;
    }
    
    if (value === '') {
        alert('❌ Le commentaire est obligatoire');
        textarea.focus();
        return false;
    }
    
    return true;
}

// Validation pour le formulaire "Répondre au commentaire"
function validateReplyForm(form) {
    const textarea = form.querySelector('textarea[name="content"]');
    const value = textarea.value.trim();
    const minLength = 2;
    const maxLength = 500;
    
    if (value.length < minLength) {
        alert('❌ La réponse doit contenir au moins ' + minLength + ' caractères');
        textarea.focus();
        return false;
    }
    
    if (value.length > maxLength) {
        alert('❌ La réponse ne peut pas dépasser ' + maxLength + ' caractères');
        textarea.focus();
        return false;
    }
    
    if (value === '') {
        alert('❌ La réponse est obligatoire');
        textarea.focus();
        return false;
    }
    
    return true;
}

// Initialiser les compteurs de caractères
function initCharCounters() {
    console.log('🚀 Initialisation des compteurs de caractères...');
    
    document.querySelectorAll('.add-comment textarea, .reply-form textarea').forEach(textarea => {
        // Événement pour la saisie
        textarea.addEventListener('input', function() {
            validateCommentField(this);
        });
        
        textarea.addEventListener('blur', function() {
            validateCommentField(this);
        });
        
        // Initialiser l'état initial
        validateCommentField(textarea);
    });
    
    console.log('✅ Compteurs de caractères initialisés');
}

// Initialisation des commentaires
function initComments() {
    console.log('🚀 Initialisation des commentaires...');
    
    // S'assurer que toutes les sections commentaires sont cachées au départ
    document.querySelectorAll('.comments-section').forEach(section => {
        section.style.display = 'none';
        section.classList.remove('active');
    });
    
    console.log('✅ Initialisation des commentaires terminée');
}

// Initialisation des réponses
function initReplies() {
    console.log('🚀 Initialisation des réponses...');
    
    // S'assurer que toutes les sections de réponses sont cachées au départ
    document.querySelectorAll('.replies-section').forEach(section => {
        section.style.display = 'none';
    });
    
    console.log('✅ Initialisation des réponses terminée');
}

// Initialisation des formulaires de réponse
function initReplyForms() {
    console.log('🚀 Initialisation des formulaires de réponse...');
    
    // Cacher tous les formulaires de réponse au départ
    document.querySelectorAll('.reply-form').forEach(form => {
        form.style.display = 'none';
    });
    
    console.log('✅ Formulaires de réponse initialisés');
}

// ===== FONCTIONS EXISTANTES =====

// Create floating particles
function createParticles() {
    const particlesContainer = document.getElementById('particles');
    if (!particlesContainer) return;
    
    const particleCount = 30;

    for (let i = 0; i < particleCount; i++) {
        const particle = document.createElement('div');
        particle.className = 'particle';
        particle.style.left = Math.random() * 100 + '%';
        particle.style.animationDelay = Math.random() * 15 + 's';
        particle.style.animationDuration = (Math.random() * 10 + 15) + 's';
        
        if (Math.random() > 0.5) {
            particle.style.background = '#00B2FF';
        }
        
        particlesContainer.appendChild(particle);
    }
}

// Mobile menu toggle
function initMobileMenu() {
    const menuToggle = document.getElementById('menuToggle');
    const navLinks = document.getElementById('navLinks');

    if (menuToggle && navLinks) {
        menuToggle.addEventListener('click', () => {
            menuToggle.classList.toggle('active');
            navLinks.classList.toggle('active');
        });

        document.querySelectorAll('.nav-links a').forEach(link => {
            link.addEventListener('click', () => {
                menuToggle.classList.remove('active');
                navLinks.classList.remove('active');
            });
        });
    }
}

// Active navigation highlighting
function initNavHighlight() {
    const sections = document.querySelectorAll('section');
    const navItems = document.querySelectorAll('.nav-link');

    function updateActiveNav() {
        const scrollPosition = window.pageYOffset + 100;

        sections.forEach((section) => {
            const sectionTop = section.offsetTop;
            const sectionHeight = section.offsetHeight;

            if (scrollPosition >= sectionTop && scrollPosition < sectionTop + sectionHeight) {
                navItems.forEach(item => item.classList.remove('active'));
                const currentNav = document.querySelector(`.nav-link[href="#${section.id}"]`);
                if (currentNav) currentNav.classList.add('active');
            }
        });
    }

    window.addEventListener('scroll', updateActiveNav);
    updateActiveNav();
}

// Navbar scroll effect
function initNavbarScroll() {
    const navbar = document.getElementById('navbar');
    if (navbar) {
        window.addEventListener('scroll', function() {
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });
    }
}

// Smooth scrolling
function initSmoothScroll() {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
}

// Feature tabs functionality
function initTabs() {
    const tabs = document.querySelectorAll('.tab-item');
    const panels = document.querySelectorAll('.content-panel');

    tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            const tabId = tab.getAttribute('data-tab');
            
            tabs.forEach(t => t.classList.remove('active'));
            panels.forEach(p => p.classList.remove('active'));
            
            tab.classList.add('active');
            const panel = document.getElementById(tabId);
            if (panel) panel.classList.add('active');
        });
    });
}

// Form submission
function initForms() {
    const contactForm = document.getElementById('contactForm');
    if (contactForm) {
        contactForm.addEventListener('submit', function(e) {
            e.preventDefault();
            alert('Message sent! We\'ll get back to you soon.');
            this.reset();
        });
    }
}

// Text rotation with character animation
function initTextRotation() {
    const textSets = document.querySelectorAll('.text-set');
    if (textSets.length === 0) return;
    
    let currentIndex = 0;
    let isAnimating = false;

    function wrapTextInSpans(element) {
        const text = element.textContent;
        element.innerHTML = text.split('').map((char, i) => 
            `<span class="char" style="animation-delay: ${i * 0.05}s">${char === ' ' ? '&nbsp;' : char}</span>`
        ).join('');
    }

    function animateTextIn(textSet) {
        const glitchText = textSet.querySelector('.glitch-text');
        const subtitle = textSet.querySelector('.subtitle');
        
        if (glitchText) {
            wrapTextInSpans(glitchText);
            glitchText.setAttribute('data-text', glitchText.textContent);
        }
        
        setTimeout(() => {
            if (subtitle) subtitle.classList.add('visible');
        }, 800);
    }

    function animateTextOut(textSet) {
        const chars = textSet.querySelectorAll('.char');
        const subtitle = textSet.querySelector('.subtitle');
        
        chars.forEach((char, i) => {
            char.style.animationDelay = `${i * 0.02}s`;
            char.classList.add('out');
        });
        
        if (subtitle) subtitle.classList.remove('visible');
    }

    function rotateText() {
        if (isAnimating) return;
        isAnimating = true;

        const currentSet = textSets[currentIndex];
        const nextIndex = (currentIndex + 1) % textSets.length;
        const nextSet = textSets[nextIndex];

        animateTextOut(currentSet);

        setTimeout(() => {
            currentSet.classList.remove('active');
            nextSet.classList.add('active');
            animateTextIn(nextSet);
            
            currentIndex = nextIndex;
            isAnimating = false;
        }, 600);
    }

    textSets[0].classList.add('active');
    animateTextIn(textSets[0]);

    setTimeout(() => {
        setInterval(rotateText, 5000);
    }, 4000);

    // Random glitch effect
    setInterval(() => {
        const glitchTexts = document.querySelectorAll('.glitch-text');
        glitchTexts.forEach(text => {
            if (Math.random() > 0.95) {
                text.style.animation = 'none';
                setTimeout(() => {
                    text.style.animation = '';
                }, 200);
            }
        });
    }, 3000);
}

// File input handlers
function initFileInputs() {
    const fileInputs = document.querySelectorAll('input[type="file"]');
    fileInputs.forEach(input => {
        input.addEventListener('change', function() {
            const fileName = this.files[0] ? this.files[0].name : 'Aucun fichier choisi';
            const fileNameSpan = this.parentElement.querySelector('.file-name');
            if (fileNameSpan) {
                fileNameSpan.textContent = fileName;
            }
        });
    });
}

// Post cards animation
function initPostAnimations() {
    const postCards = document.querySelectorAll('.post-card');
    postCards.forEach((card, index) => {
        card.style.animationDelay = `${index * 0.1}s`;
        card.classList.add('fade-in-up');
    });
}

// Confirmation de suppression
function initDeleteConfirmations() {
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('btn-delete')) {
            if (!confirm('Êtes-vous sûr de vouloir supprimer ce commentaire ?')) {
                e.preventDefault();
            }
        }
    });
}

// Initialisation principale
document.addEventListener('DOMContentLoaded', function() {
    console.log('🎉 DOM chargé - Début de l\'initialisation');
    
    // Initialisation dans l'ordre
    initComments();
    initReplies();
    initReplyForms();
    initCharCounters();
    initMobileMenu();
    initNavHighlight();
    initNavbarScroll();
    initSmoothScroll();
    initTabs();
    initForms();
    createParticles();
    initTextRotation();
    initFileInputs();
    initPostAnimations();
    initDeleteConfirmations();
    
    console.log('✅ Toutes les initialisations sont terminées');
});

// Styles dynamiques
const style = document.createElement('style');
style.textContent = `
    .fade-in-up {
        animation: fadeInUp 0.6s ease-out forwards;
        opacity: 0;
        transform: translateY(30px);
    }

    @keyframes fadeInUp {
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    /* Styles pour les états de validation */
    textarea.success {
        border-color: #4CAF50 !important;
        box-shadow: 0 0 8px rgba(76, 175, 80, 0.3) !important;
        background: rgba(76, 175, 80, 0.02) !important;
    }

    textarea.error {
        border-color: #ff4444 !important;
        box-shadow: 0 0 8px rgba(255, 68, 68, 0.3) !important;
        background: rgba(255, 68, 68, 0.02) !important;
    }

    .char-counter {
        text-align: right;
        font-size: 0.8em;
        margin-top: 8px;
        padding: 8px 12px;
        border-radius: 4px;
        font-weight: 500;
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid rgba(255, 255, 255, 0.1);
        transition: all 0.3s ease;
        min-height: 20px;
    }

    .char-counter.success {
        color: #4CAF50;
        background: rgba(76, 175, 80, 0.1);
        border-color: #4CAF50;
        box-shadow: 0 2px 8px rgba(76, 175, 80, 0.2);
    }

    .char-counter.error {
        color: #ff4444;
        background: rgba(255, 68, 68, 0.1);
        border-color: #ff4444;
        box-shadow: 0 2px 8px rgba(255, 68, 68, 0.2);
    }
`;
document.head.appendChild(style);