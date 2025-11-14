// app.js - utilidades sencillas
window.APP_CURRENCY = window.APP_CURRENCY || { symbol: '$', position: 'left' };
function fmtCurrency(n){ const num = Number(n)||0; const v = num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); return (window.APP_CURRENCY.position==='right') ? (v + ' ' + window.APP_CURRENCY.symbol) : (window.APP_CURRENCY.symbol + v); }
function qs(sel){return document.querySelector(sel)}
function qsa(sel){return document.querySelectorAll(sel)}

// ejemplo: mostrar notificación sencilla
function showToast(msg){
  let el = document.createElement('div');
  el.textContent = msg;
  el.style.position='fixed';
  el.style.right='16px';
  el.style.bottom='16px';
  el.style.background='#333';
  el.style.color='#fff';
  el.style.padding='8px 12px';
  el.style.borderRadius='6px';
  document.body.appendChild(el);
  setTimeout(()=>{el.remove()},3000);
}

// Función para crear campo de autocompletado de productos
function createProductAutocomplete(input, onSelect) {
  let dropdown = document.createElement('div');
  dropdown.className = 'autocomplete-dropdown';
  input.parentNode.style.position = 'relative';
  input.parentNode.appendChild(dropdown);

  let debounceTimer;
  input.addEventListener('input', function() {
    clearTimeout(debounceTimer);
    dropdown.style.display = 'none';
    
    if(this.value.length < 2) return;
    
    debounceTimer = setTimeout(async () => {
      try {
        const res = await fetch(`api/search_products.php?q=${encodeURIComponent(this.value)}`);
        const products = await res.json();
        
        if(products.length) {
          dropdown.innerHTML = products.map(p => `
            <div class="autocomplete-item" data-product='${JSON.stringify(p)}'>
              <div>${p.code} - ${p.name}</div>
              <div class="autocomplete-detail">
                Stock: ${p.stock} | Precio: ${fmtCurrency(p.price)}
              </div>
            </div>
          `).join('');
          
          dropdown.style.display = 'block';
          
          dropdown.querySelectorAll('.autocomplete-item').forEach(item => {
            item.addEventListener('click', function() {
              const product = JSON.parse(this.dataset.product);
              input.value = product.code;
              dropdown.style.display = 'none';
              if(onSelect) onSelect(product);
            });
          });
        }
      } catch(e) {
        console.error('Error buscando productos:', e);
      }
    }, 300);
  });

  // Cerrar dropdown al hacer clic fuera
  document.addEventListener('click', function(e) {
    if(!input.contains(e.target) && !dropdown.contains(e.target)) {
      dropdown.style.display = 'none';
    }
  });

  return dropdown;
}
// ...existing code...

document.addEventListener('DOMContentLoaded', function() {
    const clientInput = document.getElementById('client');
    const clientIdInput = document.getElementById('client_id');
    const suggestionsContainer = document.getElementById('client-suggestions');
    
    if (clientInput) {
        let timeoutId;
        
        clientInput.addEventListener('input', function() {
            clearTimeout(timeoutId);
            
            const search = this.value.trim();
            if (search.length < 2) {
                suggestionsContainer.style.display = 'none';
                return;
            }
            
            timeoutId = setTimeout(() => {
                fetch(`api/search_clients.php?q=${encodeURIComponent(search)}`)
                    .then(response => response.json())
                    .then(data => {
                        suggestionsContainer.innerHTML = '';
                        
                        if (data.length > 0) {
                            data.forEach(client => {
                                const div = document.createElement('div');
                                div.className = 'suggestion-item';
                                div.textContent = `${client.name} ${client.document_number ? '- ' + client.document_number : ''}`;
                                div.addEventListener('click', () => {
                                    clientInput.value = client.name;
                                    clientIdInput.value = client.id;
                                    suggestionsContainer.style.display = 'none';
                                });
                                suggestionsContainer.appendChild(div);
                            });
                            suggestionsContainer.style.display = 'block';
                        } else {
                            suggestionsContainer.style.display = 'none';
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        suggestionsContainer.style.display = 'none';
                    });
            }, 300);
        });

        // Cerrar sugerencias al hacer clic fuera
        document.addEventListener('click', function(e) {
            if (!clientInput.contains(e.target) && !suggestionsContainer.contains(e.target)) {
                suggestionsContainer.style.display = 'none';
            }
        });
    }
});
