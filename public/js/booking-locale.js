(() => {
    const rows = window.CargoLocaleCatalog.rows;
    Object.assign(rows, {
        'Orders & payments': ['Pesanan & pembayaran','Pesanan & pembayaran','Pedidos y pagos','Commandes et paiements','Bestellungen & Zahlungen','Pedidos e pagamentos','الطلبات والمدفوعات','订单与付款','注文と支払い'],
        'Book a shipment': ['Pesan pengiriman','Tempah penghantaran','Reservar envío','Réserver un envoi','Sendung buchen','Reservar envio','حجز شحنة','预订运输','配送を予約'],
        'Tracking workspace': ['Ruang pelacakan','Ruang penjejakan','Panel de seguimiento','Espace de suivi','Sendungsverfolgung','Painel de rastreamento','مساحة التتبع','追踪工作台','追跡画面'],
        'Booking tariffs': ['Tarif pemesanan','Tarif tempahan','Tarifas de reserva','Tarifs de réservation','Buchungstarife','Tarifas de reserva','تعريفات الحجز','预订费率','予約料金'],
        'Order details': ['Detail pesanan','Butiran pesanan','Detalles del pedido','Détails de commande','Bestelldetails','Detalhes do pedido','تفاصيل الطلب','订单详情','注文詳細'],
        'Calculate shipping': ['Hitung ongkos kirim','Kira kos penghantaran','Calcular envío','Calculer le prix','Versand berechnen','Calcular frete','حساب الشحن','计算运费','送料を計算'],
        'Confirm payment': ['Konfirmasi pembayaran','Sahkan bayaran','Confirmar pago','Confirmer le paiement','Zahlung bestätigen','Confirmar pagamento','تأكيد الدفع','确认付款','支払いを確定'],
        'Download invoice': ['Unduh faktur','Muat turun invois','Descargar factura','Télécharger la facture','Rechnung herunterladen','Baixar fatura','تنزيل الفاتورة','下载发票','請求書をダウンロード'],
        'Paid': ['Lunas','Dibayar','Pagado','Payé','Bezahlt','Pago','مدفوع','已付款','支払済み'],
        'Payment': ['Pembayaran','Pembayaran','Pago','Paiement','Zahlung','Pagamento','الدفع','付款','支払い'],
        'Payment method': ['Metode pembayaran','Kaedah bayaran','Método de pago','Mode de paiement','Zahlungsmethode','Método de pagamento','طريقة الدفع','付款方式','支払方法'],
        'Confirmation records the amount in CargoTrace. No funds are transferred.': ['Konfirmasi mencatat nominal di CargoTrace tanpa memindahkan dana.','Pengesahan merekodkan jumlah tanpa memindahkan dana.','La confirmación registra el importe sin transferir fondos.','La confirmation enregistre le montant sans transfert de fonds.','Die Bestätigung erfasst den Betrag ohne Geldtransfer.','A confirmação registra o valor sem transferir fundos.','يُسجّل التأكيد المبلغ دون تحويل أموال.','确认只记录金额，不会转账。','確認は金額を記録するだけで、送金は行われません。']
    });
    const indonesian = {
        'Route & cargo': 'Rute & muatan', 'Available route': 'Rute tersedia', 'Choose a route and service': 'Pilih rute dan layanan',
        'Cargo description': 'Deskripsi muatan', 'Actual weight (kg)': 'Berat aktual (kg)', 'Length (cm)': 'Panjang (cm)', 'Width (cm)': 'Lebar (cm)', 'Height (cm)': 'Tinggi (cm)',
        'Add packing service': 'Tambahkan layanan kemasan', 'Collection & delivery': 'Penjemputan & pengantaran',
        'Sender name': 'Nama pengirim', 'Sender phone': 'Telepon pengirim', 'Recipient name': 'Nama penerima', 'Recipient phone': 'Telepon penerima',
        'Pickup address': 'Alamat penjemputan', 'Delivery address': 'Alamat pengantaran', 'Shipping quote': 'Perkiraan ongkos', 'Your estimate': 'Perkiraan Anda',
        'Base charge': 'Biaya dasar', 'Weight charge': 'Biaya berat', 'Billable weight': 'Berat tagihan', 'Volumetric weight': 'Berat volumetrik', 'Packing': 'Kemasan',
        'Create order & continue': 'Buat pesanan & lanjutkan', 'Recalculate after editing': 'Hitung ulang setelah mengubah',
        'Consignment': 'Muatan', 'Collection': 'Penjemputan', 'Delivery': 'Pengantaran', 'Payment history': 'Riwayat pembayaran', 'No payment attempts yet.': 'Belum ada percobaan pembayaran.',
        'Price breakdown': 'Rincian biaya', 'Order total': 'Total pesanan', 'Not dispatched': 'Belum diberangkatkan', 'View order': 'Lihat pesanan',
        'Awaiting staff scheduling': 'Menunggu penjadwalan staff', 'Schedule shipment': 'Jadwalkan pengiriman', 'Create operational shipment': 'Buat pengiriman operasional',
        'All methods': 'Semua metode', 'Card': 'Kartu', 'Crypto': 'Kripto', 'Filter': 'Saring',
        'Confirm here without scanning a code.': 'Konfirmasi di sini tanpa memindai kode.',
        'Confirm here without connecting a wallet.': 'Konfirmasi di sini tanpa menghubungkan dompet.',
        'Confirm here without entering card details.': 'Konfirmasi di sini tanpa memasukkan data kartu.',
        'Booking reference': 'Referensi pesanan', 'Confirmed booking value': 'Nilai pesanan terkonfirmasi',
        'No bookings yet': 'Belum ada pesanan', 'Add tariff': 'Tambah tarif', 'Pending': 'Menunggu pembayaran', 'Failed': 'Gagal', 'Expired': 'Kedaluwarsa',
        'Shipment archived': 'Pengiriman diarsipkan', 'Shipment unavailable': 'Pengiriman tidak tersedia',
        'This shipment has been archived. Your booking, payment history and invoice remain available.': 'Pengiriman telah diarsipkan. Pesanan, riwayat pembayaran, dan invoice tetap tersedia.',
        'Contact staff for help with the linked shipment. Your booking and invoice remain available.': 'Hubungi staff untuk bantuan terkait pengiriman ini. Pesanan dan faktur tetap tersedia.',
        'Do not enter bank or card credentials. None are needed.': 'Tidak perlu memasukkan data rekening atau kartu.'
    };
    for (const [source, translation] of Object.entries(indonesian)) {
        if (!rows[source]) rows[source] = Array(9).fill(source);
        rows[source][0] = translation;
    }
})();
