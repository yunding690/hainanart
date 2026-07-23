    </div>
  </main>
</div>
<script>
function generateEntryHash() {
  const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
  let hash = '';
  for (let i = 0; i < 64; i++) {
    hash += chars.charAt(Math.floor(Math.random() * chars.length));
  }
  const input = document.querySelector('input[name="entry_hash"]');
  if (input) input.value = hash;
}
</script>
</body>
</html>
