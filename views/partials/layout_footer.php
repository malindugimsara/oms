        </main>
    </div>

    <!-- Global Ctrl+K Command Palette -->
    <div id="cmdPaletteModal" class="cmd-modal-overlay hidden">
        <div class="cmd-palette-box" role="dialog" aria-modal="true" aria-label="Quick Command Search">
            <div class="cmd-input-row">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#ff5a00" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" id="cmdSearchInput" class="cmd-search-input" placeholder="Type order #, phone, product, customer, or page name..." autocomplete="off">
                <kbd class="cmd-kbd">ESC</kbd>
            </div>
            <div class="cmd-results-list" id="cmdResultsList"></div>
            <div class="cmd-footer-hints">
                <span><strong>&#8593;&#8595;</strong> Navigate &bull; <strong>Enter</strong> Open</span>
                <span><strong>Ctrl+K</strong> to toggle anytime</span>
            </div>
        </div>
    </div>

    <?php require __DIR__ . '/drawers_and_modals.php'; ?>

    <script src="assets/js/app.js"></script>
</body>
</html>
