<footer style="margin-top: 2rem; padding: 1rem 0; text-align: center;">
    <?php if (basename($_SERVER['PHP_SELF']) === 'admin.php'): ?>
        <a href="index.php">Voltar à página inicial</a>
    <?php else: ?>
        <a href="admin.php">Aceder ao painel de administração</a>
    <?php endif; ?>
</footer>
</div> <!-- Fecha a div .container -->
</body>
</html>