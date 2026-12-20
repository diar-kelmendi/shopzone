<?php // The chat box in the corner of every shop page. Shown only when assistant_enabled(). ?>
<div class="assistant" id="assistant">
    <button type="button" class="assistant-toggle" id="assistant-toggle" aria-expanded="false" aria-controls="assistant-panel" hidden>
        <i aria-hidden="true" class="fas fa-comments"></i> <span>Ask our AI assistant</span>
    </button>

    <section class="assistant-panel" id="assistant-panel" aria-labelledby="assistant-title" hidden>
        <div class="assistant-head">
            <h2 id="assistant-title">AI assistant <span>– answers can be wrong</span></h2>
            <button type="button" class="assistant-close" id="assistant-close" aria-label="Close the assistant">
                <i aria-hidden="true" class="fas fa-times"></i>
            </button>
        </div>
        <p class="assistant-note">For anything important, use the <a href="contact.php">contact form</a>. Please don't type personal details. <a href="privacy.php">How chats are handled</a></p>

        <div class="assistant-log" id="assistant-log" role="log" aria-live="polite" aria-label="Chat messages" tabindex="0">
            <?php $chat = assistant_chat(); ?>
            <?php if (!$chat): ?>
                <p class="assistant-msg assistant-bot"><span class="visually-hidden">Assistant: </span>Hi! Ask me about our products, prices, stock, or the shop's rules<?php echo isLoggedIn() ? ', or ask about your own demo orders.' : '.'; ?></p>
            <?php endif; ?>
            <?php foreach ($chat as $message): ?>
                <p class="assistant-msg assistant-<?php echo $message['role'] === 'user' ? 'user' : 'bot'; ?>"><span class="visually-hidden"><?php echo $message['role'] === 'user' ? 'You: ' : 'Assistant: '; ?></span><?php echo e($message['shown']); ?></p>
            <?php endforeach; ?>
        </div>
        <p class="assistant-status" id="assistant-status" role="status"></p>

        <form class="assistant-form" id="assistant-form" action="api/assistant.php" method="POST">
            <?php echo csrf_field(); ?>
            <label for="assistant-message">Your question</label>
            <textarea id="assistant-message" name="message" rows="2" maxlength="<?php echo ASSISTANT_MAX_LENGTH; ?>" aria-describedby="assistant-hint" class="form-control"></textarea>
            <p class="field-hint" id="assistant-hint">Up to <?php echo ASSISTANT_MAX_LENGTH; ?> characters. Enter sends, Shift+Enter adds a new line.</p>
            <div class="assistant-buttons">
                <button type="submit" class="btn btn-primary btn-sm" id="assistant-send">Send</button>
                <button type="button" class="btn btn-outline btn-sm" id="assistant-clear">Clear chat</button>
            </div>
        </form>
    </section>
</div>
<script src="assets/js/assistant.js"></script>
