document.addEventListener('DOMContentLoaded', function() {
    console.log('Order confirmation page loaded');
    
    // Elements
    const printReceiptBtn = document.getElementById('printReceipt');
    const receiptModal = document.getElementById('receiptModal');
    const closeReceiptBtn = document.querySelector('.close-receipt');
    const printReceiptModalBtn = document.getElementById('printReceiptBtn');
    const receiptContent = document.getElementById('receiptContent');
    
    // Animation for elements
    animateElements();
    
    // Print Receipt Button
    if (printReceiptBtn) {
        printReceiptBtn.addEventListener('click', function() {
            generateReceiptContent();
            receiptModal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        });
    }
    
    // Close Receipt Modal
    if (closeReceiptBtn) {
        closeReceiptBtn.addEventListener('click', function() {
            receiptModal.style.display = 'none';
            document.body.style.overflow = 'auto';
        });
    }
    
    // Close modal when clicking outside
    if (receiptModal) {
        receiptModal.addEventListener('click', function(e) {
            if (e.target === receiptModal) {
                receiptModal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        });
    }
    
    // Print Receipt from Modal
    if (printReceiptModalBtn) {
        printReceiptModalBtn.addEventListener('click', function() {
            printReceipt();
        });
    }
    
    // Generate Receipt Content
    function generateReceiptContent() {
        const orderNumberElement = document.querySelector('.order-number strong');
        const orderDateElement = document.querySelector('.order-date strong');
        const deliveryDateElement = document.querySelector('.delivery-date strong');
        const totalAmountElement = document.querySelector('.card-amount');
        const products = document.querySelectorAll('.product-item');
        
        if (!orderNumberElement || !orderDateElement || !totalAmountElement) {
            console.error('Required elements not found for receipt generation');
            alert('Impossible de générer le reçu. Données manquantes.');
            return;
        }
        
        const orderNumber = orderNumberElement.textContent;
        const orderDate = orderDateElement.textContent;
        const deliveryDate = deliveryDateElement ? deliveryDateElement.textContent : 'À confirmer';
        const totalAmount = totalAmountElement.textContent;
        
        let receiptHTML = `
            <div class="receipt">
                <div class="receipt-header">
                    <img src="../../images/Photos/Group 5.png" alt="WeBuy Logo" style="height: 40px; margin-bottom: 1rem;">
                    <h2 style="color: #4a6cf7; margin-bottom: 0.5rem;">WeBuy</h2>
                    <p style="color: #6c757d; margin-bottom: 2rem;">Votre partenaire d'achat en Chine</p>
                </div>
                
                <div class="receipt-info">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 1rem;">
                        <div>
                            <strong>Numéro de commande:</strong><br>
                            ${orderNumber}
                        </div>
                        <div style="text-align: right;">
                            <strong>Date:</strong><br>
                            ${orderDate}
                        </div>
                    </div>
                    <div style="margin-bottom: 1rem;">
                        <strong>Livraison estimée:</strong><br>
                        ${deliveryDate}
                    </div>
                </div>
                
                <div class="receipt-items">
                    <table style="width: 100%; border-collapse: collapse; margin: 1rem 0;">
                        <thead>
                            <tr style="background: #f8f9fa;">
                                <th style="text-align: left; padding: 0.75rem; border-bottom: 2px solid #dee2e6;">Produit</th>
                                <th style="text-align: right; padding: 0.75rem; border-bottom: 2px solid #dee2e6;">Qté</th>
                                <th style="text-align: right; padding: 0.75rem; border-bottom: 2px solid #dee2e6;">Prix</th>
                                <th style="text-align: right; padding: 0.75rem; border-bottom: 2px solid #dee2e6;">Total</th>
                            </tr>
                        </thead>
                        <tbody>
        `;
        
        products.forEach(product => {
            const name = product.querySelector('h4')?.textContent || 'Produit';
            const quantityElement = product.querySelector('.quantity');
            const priceElement = product.querySelector('.price');
            const totalElement = product.querySelector('.product-total');
            
            const quantity = quantityElement ? quantityElement.textContent.replace('Quantité: ', '') : '1';
            const price = priceElement ? priceElement.textContent : '0 FCFA';
            const total = totalElement ? totalElement.textContent : '0 FCFA';
            
            receiptHTML += `
                <tr>
                    <td style="padding: 0.75rem; border-bottom: 1px solid #dee2e6;">${name}</td>
                    <td style="text-align: right; padding: 0.75rem; border-bottom: 1px solid #dee2e6;">${quantity}</td>
                    <td style="text-align: right; padding: 0.75rem; border-bottom: 1px solid #dee2e6;">${price}</td>
                    <td style="text-align: right; padding: 0.75rem; border-bottom: 1px solid #dee2e6;">${total}</td>
                </tr>
            `;
        });
        
        // Get summary amounts
        const summaryCards = document.querySelectorAll('.summary-card');
        let chinaAmount = '0 FCFA';
        let shippingAmount = '0 FCFA';
        let transportMode = 'Avion Express';
        
        if (summaryCards.length >= 4) {
            const chinaCard = summaryCards[1];
            const shippingCard = summaryCards[2];
            const transportCard = summaryCards[3];
            
            chinaAmount = chinaCard?.querySelector('.card-amount')?.textContent || '0 FCFA';
            shippingAmount = shippingCard?.querySelector('.card-amount')?.textContent || '0 FCFA';
            transportMode = transportCard?.querySelector('.card-amount')?.textContent || 'Avion Express';
        }
        
        receiptHTML += `
                        </tbody>
                    </table>
                </div>
                
                <div class="receipt-totals" style="margin-top: 2rem;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                        <span>Prix Chine:</span>
                        <strong>${chinaAmount}</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                        <span>Transport (${transportMode}):</span>
                        <strong>${shippingAmount}</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-top: 1rem; padding-top: 1rem; border-top: 2px solid #dee2e6; font-size: 1.2rem;">
                        <span><strong>TOTAL:</strong></span>
                        <strong>${totalAmount}</strong>
                    </div>
                </div>
                
                <div class="receipt-footer" style="margin-top: 2rem; padding-top: 1rem; border-top: 1px dashed #dee2e6; text-align: center; color: #6c757d; font-size: 0.9rem;">
                    <p>Merci pour votre confiance !</p>
                    <p>WeBuy - Votre partenaire d'achat en Chine</p>
                    <p>Contact: +237 6 77 77 77 77 | support@webuy.cm</p>
                </div>
            </div>
        `;
        
        if (receiptContent) {
            receiptContent.innerHTML = receiptHTML;
        }
    }
    
    // Print Receipt Function
    function printReceipt() {
        const printWindow = window.open('', '_blank');
        const receiptHTML = receiptContent.innerHTML;
        
        printWindow.document.write(`
            <!DOCTYPE html>
            <html lang="fr">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>Reçu de commande</title>
                <style>
                    body {
                        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                        line-height: 1.6;
                        color: #333;
                        max-width: 800px;
                        margin: 0 auto;
                        padding: 20px;
                    }
                    
                    .receipt {
                        border: 2px solid #4a6cf7;
                        border-radius: 8px;
                        padding: 30px;
                        background: white;
                    }
                    
                    .receipt-header {
                        text-align: center;
                        margin-bottom: 30px;
                    }
                    
                    .receipt-header h2 {
                        color: #4a6cf7;
                        margin: 10px 0 5px;
                    }
                    
                    .receipt-header p {
                        color: #666;
                    }
                    
                    table {
                        width: 100%;
                        border-collapse: collapse;
                        margin: 20px 0;
                    }
                    
                    th, td {
                        padding: 12px;
                        text-align: left;
                        border-bottom: 1px solid #ddd;
                    }
                    
                    th {
                        background-color: #f8f9fa;
                        font-weight: bold;
                    }
                    
                    .receipt-totals {
                        margin-top: 30px;
                    }
                    
                    .receipt-footer {
                        margin-top: 30px;
                        padding-top: 20px;
                        border-top: 1px dashed #ddd;
                        text-align: center;
                        color: #666;
                        font-size: 14px;
                    }
                    
                    @media print {
                        body {
                            padding: 0;
                        }
                        
                        .receipt {
                            border: none;
                            padding: 0;
                        }
                        
                        @page {
                            margin: 20px;
                        }
                    }
                </style>
            </head>
            <body>
                ${receiptHTML}
                <script>
                    window.onload = function() {
                        window.print();
                        setTimeout(function() {
                            window.close();
                        }, 500);
                    }
                <\/script>
            </body>
            </html>
        `);
        
        printWindow.document.close();
    }
    
    // Animate elements on load
    function animateElements() {
        const elements = document.querySelectorAll('.summary-card, .details-section, .step');
        
        elements.forEach((element, index) => {
            element.style.opacity = '0';
            element.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                element.style.transition = 'all 0.5s ease';
                element.style.opacity = '1';
                element.style.transform = 'translateY(0)';
            }, 100 * index);
        });
    }
    
    // Save order data to localStorage for quick access
    const orderNumberElement = document.querySelector('.order-number strong');
    const orderDateElement = document.querySelector('.order-date strong');
    const totalAmountElement = document.querySelector('.card-amount');
    
    if (orderNumberElement && orderDateElement && totalAmountElement) {
        const orderData = {
            number: orderNumberElement.textContent,
            date: orderDateElement.textContent,
            total: totalAmountElement.textContent
        };
        
        localStorage.setItem('lastOrder', JSON.stringify(orderData));
    }
    
    // Show success message with confetti effect
    setTimeout(() => {
        showConfetti();
    }, 1000);
    
    // Simple confetti effect
    function showConfetti() {
        const confettiCount = 30;
        const confettiContainer = document.createElement('div');
        confettiContainer.style.position = 'fixed';
        confettiContainer.style.top = '0';
        confettiContainer.style.left = '0';
        confettiContainer.style.width = '100%';
        confettiContainer.style.height = '100%';
        confettiContainer.style.pointerEvents = 'none';
        confettiContainer.style.zIndex = '9999';
        document.body.appendChild(confettiContainer);
        
        const colors = ['#4a6cf7', '#28a745', '#ffc107', '#dc3545', '#17a2b8'];
        
        for (let i = 0; i < confettiCount; i++) {
            const confetti = document.createElement('div');
            confetti.style.position = 'absolute';
            confetti.style.width = '10px';
            confetti.style.height = '10px';
            confetti.style.backgroundColor = colors[Math.floor(Math.random() * colors.length)];
            confetti.style.borderRadius = '50%';
            confetti.style.left = Math.random() * 100 + 'vw';
            confetti.style.top = '-10px';
            confetti.style.opacity = '0.8';
            confettiContainer.appendChild(confetti);
            
            // Animation
            const animation = confetti.animate([
                { transform: 'translateY(0) rotate(0deg)', opacity: 1 },
                { transform: `translateY(${window.innerHeight}px) rotate(${Math.random() * 360}deg)`, opacity: 0 }
            ], {
                duration: 1000 + Math.random() * 1000,
                easing: 'cubic-bezier(0.215, 0.61, 0.355, 1)'
            });
            
            animation.onfinish = () => {
                confetti.remove();
                if (confettiContainer.children.length === 0) {
                    confettiContainer.remove();
                }
            };
        }
    }
    
    // Keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        // Ctrl + P to print
        if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
            e.preventDefault();
            generateReceiptContent();
            setTimeout(() => {
                printReceipt();
            }, 100);
        }
        
        // Escape to close modal
        if (e.key === 'Escape' && receiptModal && receiptModal.style.display === 'flex') {
            receiptModal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
    });
    
    // Auto-close alert messages after 5 seconds
    const alertMessages = document.querySelectorAll('.alert-error');
    alertMessages.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(() => {
                if (alert.parentNode) {
                    alert.parentNode.removeChild(alert);
                }
            }, 500);
        }, 5000);
    });
});