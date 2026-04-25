</main>
<section class="ai-chat-widget" data-ai-chatbot data-endpoint="<?= BASE_URL ?>/api/ai-assistant.php" aria-label="AI Assistant">
	<button type="button" class="ai-chat-toggle" data-ai-toggle>AI Assistant</button>
	<div class="ai-chat-panel" data-ai-panel hidden>
		<div class="ai-chat-header">
			<strong>ModernFarming AI</strong>
			<button type="button" class="ai-chat-close" data-ai-close aria-label="Close">x</button>
		</div>
		<div class="ai-chat-messages" data-ai-messages>
			<div class="ai-chat-bubble ai">Hi, ask me about crops, soil, pests, weather, or marketplace tips.</div>
		</div>
		<div class="ai-chat-context" data-ai-image-context hidden>
			<span data-ai-image-label>Talking about selected image</span>
			<button type="button" class="ai-chat-context-clear" data-ai-clear-image>Clear</button>
		</div>
		<form class="ai-chat-form" data-ai-form>
			<input type="text" class="ai-chat-input" data-ai-input placeholder="Type your message" minlength="2" required>
			<button type="submit" class="btn small">Send</button>
		</form>
	</div>
</section>
<script src="<?= BASE_URL ?>/js/main.js?v=<?= (int) @filemtime(__DIR__ . '/../public/js/main.js') ?>"></script>
</body>
</html>
