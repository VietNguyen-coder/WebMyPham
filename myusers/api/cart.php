document.getElementById('btn-checkout').addEventListener('click', async ()=>{
  if (!cart || !cart.length){ alert('Giỏ hàng đang trống.'); return; }
  // Try to sync current cart to server before navigating
  try{
    for (const it of cart){
      await fetch('api/cart.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'add', product_id: it.id||it.product_id, quantity: Number(it.quantity||1) })
      });
    }
  }catch(e){ /* ignore and continue */ }
  // Redirect to checkout
  location.href = 'checkout.php';
});