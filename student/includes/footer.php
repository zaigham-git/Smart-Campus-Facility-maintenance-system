</main>
</div>

<script>
// Status aur priority badges ko unke text ke hisaab se rang deta hai
// (Pending = peela, In Progress = neela, Resolved = hara)
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.status, .priority').forEach(function (badge) {
        var text = badge.textContent.trim().toLowerCase().replace(/\s+/g, '-');
        var allowed = ['pending', 'in-progress', 'resolved', 'low', 'medium', 'high'];

        if (allowed.indexOf(text) !== -1) {
            badge.classList.add(text);
        }
    });
});
</script>

</body>
</html>