<?php

declare(strict_types=1);

return [
    'order_shipped' => ':brand: :number numaralı siparişiniz kargoya verildi. Takip: :link',
    'order_delivered' => ':brand: :number numaralı siparişiniz teslim edildi. Bizi tercih ettiğiniz için teşekkür ederiz.',
    'bank_transfer_reminder' => ':brand: :number numaralı siparişinizin :amount tutarındaki havalesi bekleniyor. IBAN: :iban. Son ödeme: :due. Açıklamaya sipariş numarasını yazın.',
    'appointment_reminder' => ':brand: Randevunuz :when tarihinde. Görüşmek üzere.',
    'abandoned_cart' => ':brand: Sepetiniz sizi bekliyor: :link Ret: :stop',
    'abandoned_cart_code' => ':brand: Sepetiniz sizi bekliyor, :value indirim kodunuz :code (:until tarihine kadar, tek kullanımlık): :link Ret: :stop',
    'order_received' => ':brand: :number numaralı siparişiniz alındı. Takip: :link',
    'payment_link' => ':brand: :number numaralı siparişinizin kart ödemesini bu bağlantıdan yapabilirsiniz: :link',
    'order_cancelled' => ':brand: :number numaralı siparişiniz iptal edildi. Ayrıntı: :link',
    'bank_transfer_instructions' => ':brand: :number numaralı siparişiniz için :amount havale bekliyoruz. IBAN: :iban. Açıklamaya sipariş numarasını yazın.',
    'bank_transfer_expired' => ':brand: Ödeme süresi dolduğu için :number numaralı siparişiniz iptal edildi. Ayrıntı: :link',
    'appointment_status' => ':brand: Randevunuz :status. Tarih: :when',
    'appointment_states' => ['confirmed' => 'onaylandı', 'rescheduled' => 'yeni bir tarihe alındı', 'cancelled' => 'iptal edildi'],
    'order_in_production' => ':brand: :number numaralı siparişiniz üretime alındı. Ayrıntı: :link',
    'payment_failed' => ':brand: :number numaralı siparişinizin ödemesi alınamadı. Yeniden denemek için: :link',
    'delivery_date_changed' => ':brand: :number numaralı siparişinizin teslim tarihi :date olarak güncellendi. Ayrıntı: :link',
    'return_status' => ':brand: :number numaralı siparişinizin iade talebi: :status. Ayrıntı: :link',
    'return_states' => ['requested' => 'alındı', 'info_requested' => 'ek bilgi bekleniyor', 'approved' => 'onaylandı', 'awaiting_shipment' => 'paketinizin gönderilmesi bekleniyor', 'received' => 'paketiniz bize ulaştı', 'rejected' => 'reddedildi', 'exchanged' => 'değişim tamamlandı', 'cancelled_by_customer' => 'iptal edildi'],
];
