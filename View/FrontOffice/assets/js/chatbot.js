// Chatbot functionality for Festivo Forum
class FestivoChatbot {
    constructor() {
        this.isOpen = false;
        this.isMinimized = false;
        this.typingIndicators = new Set();
        this.init();
    }

    init() {
        // Attendre que le DOM soit chargé avant d'initialiser
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => {
                this.initializeChatbot();
            });
        } else {
            // Le DOM est déjà chargé
            this.initializeChatbot();
        }
    }
    
    initializeChatbot() {
        console.log('🚀 Initialisation du chatbot...');
        
        // Vérifier que le body existe
        if (!document.body) {
            console.error('❌ document.body n\'existe pas');
            return;
        }
        
        // Créer l'interface du chatbot
        this.createChatbotUI();
        
        // Attendre un peu pour que le DOM soit prêt
        setTimeout(() => {
            // Ajouter les event listeners
            this.setupEventListeners();
            
            // Ajouter le message de bienvenue
            this.addWelcomeMessage();
            
            console.log('✅ Chatbot complètement initialisé');
        }, 100);
    }

    createChatbotUI() {
        console.log('🔧 Création de l\'interface du chatbot...');
        
        // Vérifier si les éléments existent déjà
        if (document.getElementById('chatbotToggle')) {
            console.log('⚠️ Le chatbot existe déjà, suppression de l\'ancien...');
            document.getElementById('chatbotToggle')?.remove();
            document.getElementById('chatbotContainer')?.remove();
        }
        
        // Créer le bouton toggle
        const toggleButton = document.createElement('button');
        toggleButton.id = 'chatbotToggle';
        toggleButton.className = 'chatbot-toggle';
        toggleButton.innerHTML = '🤖';
        toggleButton.title = 'Assistant AI';
        
        // Créer le conteneur du chatbot
        const chatbotContainer = document.createElement('div');
        chatbotContainer.id = 'chatbotContainer';
        chatbotContainer.className = 'chatbot-container';
        
        chatbotContainer.innerHTML = `
            <div class="chatbot-header">
                <h3>
                    <span>🤖</span>
                    Assistant AI Festivo
                </h3>
                <div class="chatbot-header-actions">
                    <button class="chatbot-header-btn" id="chatbotMinimizeBtn" title="Réduire">
                        <i>−</i>
                    </button>
                    <button class="chatbot-header-btn" id="chatbotCloseBtn" title="Fermer">
                        <i>×</i>
                    </button>
                </div>
            </div>
            
            <div class="chatbot-messages" id="chatbotMessages"></div>
            
            <div class="chatbot-quick-actions" id="chatbotQuickActions">
                <button class="quick-action-btn" data-action="generate_title">🎯 Générer un titre</button>
                <button class="quick-action-btn" data-action="generate_content">📝 Générer du contenu</button>
                <button class="quick-action-btn" data-action="help">❓ Aide</button>
            </div>
            
            <div class="chatbot-input-container">
                <input type="text" 
                       class="chatbot-input" 
                       id="chatbotInput" 
                       placeholder="Posez votre question ou décrivez votre post..."
                       autocomplete="off">
                <button class="chatbot-send-btn" id="chatbotSendBtn">
                    ➤
                </button>
            </div>
        `;
        
        // Ajouter au body
        if (document.body) {
            document.body.appendChild(toggleButton);
            document.body.appendChild(chatbotContainer);
            console.log('✅ Interface du chatbot créée et ajoutée au DOM');
        } else {
            console.error('❌ document.body n\'existe pas encore');
        }
    }

    setupEventListeners() {
        const toggleBtn = document.getElementById('chatbotToggle');
        const closeBtn = document.getElementById('chatbotCloseBtn');
        const minimizeBtn = document.getElementById('chatbotMinimizeBtn');
        const sendBtn = document.getElementById('chatbotSendBtn');
        const input = document.getElementById('chatbotInput');
        const quickActions = document.getElementById('chatbotQuickActions');

        // Toggle chatbot
        if (toggleBtn) {
            toggleBtn.addEventListener('click', () => this.toggleChatbot());
        }

        // Close chatbot
        if (closeBtn) {
            closeBtn.addEventListener('click', () => this.closeChatbot());
        }

        // Minimize chatbot
        if (minimizeBtn) {
            minimizeBtn.addEventListener('click', () => this.minimizeChatbot());
        }

        // Send message
        if (sendBtn) {
            sendBtn.addEventListener('click', () => this.sendMessage());
        }

        // Enter key to send
        if (input) {
            input.addEventListener('keypress', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    this.sendMessage();
                }
            });
            
            // Auto-focus when opened
            input.addEventListener('focus', () => {
                this.scrollToBottom();
            });
        }

        // Quick actions
        if (quickActions) {
            quickActions.addEventListener('click', (e) => {
                if (e.target.classList.contains('quick-action-btn')) {
                    const action = e.target.dataset.action;
                    this.handleQuickAction(action);
                }
            });
        }

        // Auto-focus input when chatbot opens
        const observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                if (mutation.type === 'attributes' && mutation.attributeName === 'class') {
                    const chatbot = document.getElementById('chatbotContainer');
                    if (chatbot.classList.contains('open') && !this.isMinimized) {
                        setTimeout(() => {
                            const input = document.getElementById('chatbotInput');
                            if (input) input.focus();
                        }, 300);
                    }
                }
            });
        });

        const chatbot = document.getElementById('chatbotContainer');
        if (chatbot) {
            observer.observe(chatbot, { attributes: true });
        }

        // Close chatbot when clicking outside (optional)
        document.addEventListener('click', (e) => {
            const chatbot = document.getElementById('chatbotContainer');
            const toggle = document.getElementById('chatbotToggle');
            
            if (this.isOpen && chatbot && !chatbot.contains(e.target) && e.target !== toggle) {
                // Optionnel: désactiver la fermeture en cliquant à l'extérieur
                // this.closeChatbot();
            }
        });
    }

    toggleChatbot() {
        if (this.isMinimized) {
            this.openChatbot();
        } else {
            if (this.isOpen) {
                this.closeChatbot();
            } else {
                this.openChatbot();
            }
        }
    }

    openChatbot() {
        const container = document.getElementById('chatbotContainer');
        if (container) {
            container.classList.add('open');
            container.classList.remove('minimized');
            this.isOpen = true;
            this.isMinimized = false;
            
            // Focus sur l'input
            setTimeout(() => {
                const input = document.getElementById('chatbotInput');
                if (input) input.focus();
            }, 300);
            
            this.scrollToBottom();
        }
    }

    closeChatbot() {
        const container = document.getElementById('chatbotContainer');
        if (container) {
            container.classList.remove('open');
            this.isOpen = false;
        }
    }

    minimizeChatbot() {
        const container = document.getElementById('chatbotContainer');
        if (container) {
            container.classList.add('minimized');
            container.classList.remove('open');
            this.isMinimized = true;
            this.isOpen = false;
        }
    }

    async sendMessage() {
        const input = document.getElementById('chatbotInput');
        const message = input.value.trim();
        
        if (!message) return;

        // Ajouter le message de l'utilisateur
        this.addMessage('user', message);
        input.value = '';
        this.disableInput(true);

        // Afficher l'indicateur de frappe
        const typingId = this.addTypingIndicator();

        try {
            const response = await this.sendToBackend(message, 'chat');
            
            // Supprimer l'indicateur de frappe
            this.removeTypingIndicator(typingId);
            
            if (response.success) {
                this.addMessage('bot', response.response);
                
                // Si le chatbot suggère un titre ou contenu, ajouter des boutons d'action
                this.checkForSuggestions(response.response);
            } else {
                this.addMessage('bot', `❌ Erreur: ${response.error || 'Service temporairement indisponible'}`);
                
                // Fallback local pour les erreurs
                setTimeout(() => {
                    this.addFallbackResponse(message);
                }, 1000);
            }
        } catch (error) {
            console.error('Chatbot error:', error);
            this.removeTypingIndicator(typingId);
            this.addMessage('bot', '❌ Désolé, une erreur est survenue. Veuillez réessayer.');
            
            // Fallback local
            setTimeout(() => {
                this.addFallbackResponse(message);
            }, 1000);
        } finally {
            this.disableInput(false);
            this.scrollToBottom();
        }
    }

    async handleQuickAction(action) {
        const input = document.getElementById('chatbotInput');
        
        switch (action) {
            case 'generate_title':
                input.value = "J'ai besoin d'un titre pour un post sur: ";
                input.focus();
                this.addMessage('bot', "Parfait ! Dites-moi le sujet de votre post et je générerai un titre accrocheur.");
                break;
                
            case 'generate_content':
                input.value = "J'ai besoin de contenu pour un post sur: ";
                input.focus();
                this.addMessage('bot', "Excellent ! Décrivez le sujet et je rédigerai du contenu pour votre post.");
                break;
                
            case 'help':
                this.addMessage('bot', `Je suis l'assistant AI de Festivo Forum. Je peux vous aider avec:

🎯 **Générer des titres** - Créez des titres accrocheurs pour vos posts
📝 **Rédiger du contenu** - Obtenez du contenu bien structuré
💡 **Donner des idées** - Suggestions de sujets et d'angles
❓ **Répondre aux questions** - Sur le forum et son utilisation

Pour utiliser les fonctionnalités avancées, dites-moi simplement ce dont vous avez besoin !`);
                break;
        }
        
        this.scrollToBottom();
    }

    async sendToBackend(message, action = 'chat') {
        const formData = {
            action: action,
            message: message
        };

        // Déterminer le chemin correct selon la page
        let endpoint = '';
        const currentPath = window.location.pathname;
        const currentUrl = window.location.href;
        
        // Utiliser une URL absolue basée sur la racine du site
        // Extraire le chemin de base
        const pathParts = currentPath.split('/');
        let basePath = '';
        
        // Trouver le chemin jusqu'à la racine du projet
        for (let i = 0; i < pathParts.length; i++) {
            if (pathParts[i] === 'View' || pathParts[i] === 'web finale') {
                basePath = pathParts.slice(0, i).join('/');
                break;
            }
        }
        
        // Si on est dans View/FrontOffice/ (index.php)
        if (currentPath.includes('/View/FrontOffice/') && !currentPath.includes('/post/')) {
            endpoint = '../../chatbot.php';
        }
        // Si on est dans View/FrontOffice/post/ (addPost.php)
        else if (currentPath.includes('/post/')) {
            endpoint = '../../../chatbot.php';
        }
        // Sinon, essayer le chemin relatif
        else {
            endpoint = '../../chatbot.php';
        }
        
        console.log('📤 Envoi de la requête à:', endpoint);
        console.log('📤 Données:', formData);

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(formData)
            });
            
            console.log('📥 Réponse reçue:', response.status, response.statusText);
            
            return await response.json();
        } catch (error) {
            console.error('❌ Erreur lors de l\'envoi:', error);
            throw error;
        }

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        return await response.json();
    }

    addMessage(sender, text, isTyping = false) {
        const messagesContainer = document.getElementById('chatbotMessages');
        if (!messagesContainer) return null;

        const messageDiv = document.createElement('div');
        const messageId = 'msg-' + Date.now() + '-' + Math.random().toString(36).substr(2, 9);
        
        messageDiv.id = messageId;
        messageDiv.className = `chatbot-message chatbot-message-${sender}`;
        
        if (isTyping) {
            messageDiv.classList.add('typing');
        }

        const messageContent = document.createElement('div');
        messageContent.className = 'chatbot-message-content';
        
        // Formater le texte (convertir les sauts de ligne en <br>)
        const formattedText = this.formatMessage(text);
        messageContent.innerHTML = formattedText;
        
        messageDiv.appendChild(messageContent);
        messagesContainer.appendChild(messageDiv);
        
        this.scrollToBottom();
        
        return messageId;
    }

    formatMessage(text) {
        // Échapper le HTML pour la sécurité
        const div = document.createElement('div');
        div.textContent = text;
        let safeText = div.innerHTML;
        
        // Convertir les sauts de ligne en <br>
        safeText = safeText.replace(/\n/g, '<br>');
        
        // Mettre en gras les textes entre ** **
        safeText = safeText.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
        
        return safeText;
    }

    addTypingIndicator() {
        const typingId = this.addMessage('bot', '...', true);
        this.typingIndicators.add(typingId);
        return typingId;
    }

    removeTypingIndicator(messageId) {
        const message = document.getElementById(messageId);
        if (message) {
            message.remove();
            this.typingIndicators.delete(messageId);
        }
    }

    disableInput(disabled) {
        const input = document.getElementById('chatbotInput');
        const sendBtn = document.getElementById('chatbotSendBtn');
        const quickActions = document.getElementById('chatbotQuickActions');
        
        if (input) input.disabled = disabled;
        if (sendBtn) sendBtn.disabled = disabled;
        
        // Désactiver les actions rapides
        if (quickActions) {
            const buttons = quickActions.querySelectorAll('.quick-action-btn');
            buttons.forEach(btn => {
                btn.disabled = disabled;
                btn.style.opacity = disabled ? '0.5' : '1';
            });
        }
    }

    scrollToBottom() {
        const messagesContainer = document.getElementById('chatbotMessages');
        if (messagesContainer) {
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
        }
    }

    addWelcomeMessage() {
        const messagesContainer = document.getElementById('chatbotMessages');
        if (messagesContainer && messagesContainer.children.length === 0) {
            const welcomeMessage = `Bonjour ! 👋

Je suis l'**Assistant AI** de **Festivo Forum**.

Je peux vous aider à :
🎯 **Générer des titres** accrocheurs
📝 **Rédiger du contenu** de qualité
💡 **Donner des idées** pour vos posts
❓ **Répondre à vos questions**

Utilisez les boutons rapides ci-dessous ou tapez simplement votre demande !`;
            
            this.addMessage('bot', welcomeMessage);
        }
    }

    addFallbackResponse(userMessage) {
        // Réponses de fallback simples
        const fallbackResponses = {
            'titre': "Pour générer un titre, cliquez sur 'Générer un titre' ou dites-moi le sujet de votre post.",
            'contenu': "Pour générer du contenu, cliquez sur 'Générer du contenu' ou décrivez votre sujet.",
            'aide': "Je peux vous aider avec les titres, le contenu et les questions sur le forum. Que souhaitez-vous faire ?",
            'bonjour': "Bonjour ! Comment puis-je vous aider aujourd'hui ?",
            'forum': "Festivo Forum est une plateforme communautaire pour partager vos idées et discussions."
        };
        
        const message = userMessage.toLowerCase();
        let response = "Je suis là pour vous aider avec la création de posts sur Festivo Forum. Que souhaitez-vous faire ?";
        
        for (const [keyword, fallback] of Object.entries(fallbackResponses)) {
            if (message.includes(keyword)) {
                response = fallback;
                break;
            }
        }
        
        this.addMessage('bot', response);
    }

    checkForSuggestions(response) {
        // Détecter si la réponse contient un titre ou du contenu suggéré
        const messagesContainer = document.getElementById('chatbotMessages');
        if (!messagesContainer) return;
        
        const lastMessage = messagesContainer.lastChild;
        if (!lastMessage) return;
        
        const messageContent = lastMessage.querySelector('.chatbot-message-content');
        if (!messageContent) return;
        
        const text = messageContent.textContent.toLowerCase();
        
        // Si la réponse semble être un titre (court, pas de ponctuation complexe)
        if (text.length < 100 && !text.includes('?') && !text.includes('!') && text.split(' ').length < 15) {
            this.addSuggestionButtons('title', text);
        }
        // Si la réponse semble être du contenu (plus long, structuré)
        else if (text.length > 150) {
            this.addSuggestionButtons('content', text);
        }
    }

    addSuggestionButtons(type, text) {
        const messagesContainer = document.getElementById('chatbotMessages');
        if (!messagesContainer) return;
        
        const buttonContainer = document.createElement('div');
        buttonContainer.className = 'chatbot-suggestion-buttons';
        buttonContainer.style.marginTop = '10px';
        buttonContainer.style.display = 'flex';
        buttonContainer.style.gap = '10px';
        buttonContainer.style.justifyContent = 'flex-start';
        
        if (type === 'title') {
            buttonContainer.innerHTML = `
                <button class="quick-action-btn use-title-btn" style="font-size: 0.8rem;">
                    ✨ Utiliser ce titre
                </button>
            `;
            
            // Ajouter l'événement pour utiliser le titre
            setTimeout(() => {
                const useBtn = buttonContainer.querySelector('.use-title-btn');
                if (useBtn) {
                    useBtn.addEventListener('click', () => {
                        const titleInput = document.querySelector('#title');
                        if (titleInput) {
                            titleInput.value = text;
                            titleInput.focus();
                            this.addMessage('bot', "✅ Titre copié dans le formulaire !");
                        }
                    });
                }
            }, 100);
        } else if (type === 'content') {
            buttonContainer.innerHTML = `
                <button class="quick-action-btn use-content-btn" style="font-size: 0.8rem;">
                    📋 Utiliser ce contenu
                </button>
            `;
            
            // Ajouter l'événement pour utiliser le contenu
            setTimeout(() => {
                const useBtn = buttonContainer.querySelector('.use-content-btn');
                if (useBtn) {
                    useBtn.addEventListener('click', () => {
                        const contentInput = document.querySelector('#content');
                        if (contentInput) {
                            contentInput.value = text;
                            contentInput.focus();
                            this.addMessage('bot', "✅ Contenu copié dans le formulaire !");
                        }
                    });
                }
            }, 100);
        }
        
        messagesContainer.appendChild(buttonContainer);
        this.scrollToBottom();
    }
}

// Initialiser le chatbot
let chatbotInstance = null;

// Fonction d'initialisation
function initChatbot() {
    if (chatbotInstance) {
        console.log('⚠️ Chatbot déjà initialisé');
        return;
    }
    
    try {
        chatbotInstance = new FestivoChatbot();
        // Exposer globalement pour debug
        window.festivoChatbot = chatbotInstance;
        console.log('🤖 Chatbot initialisé avec succès');
    } catch (error) {
        console.error('❌ Erreur lors de l\'initialisation du chatbot:', error);
    }
}

// Vérifier si le DOM est déjà chargé
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initChatbot);
} else {
    // Le DOM est déjà chargé, initialiser immédiatement
    initChatbot();
}

// Aussi essayer après un court délai au cas où
setTimeout(initChatbot, 500);