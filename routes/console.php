<?php

// Seat locks otomatis kadaluarsa via TTL Laravel Cache (5 menit),
// sedangkan pesanan Pending > 24 jam dibersihkan oleh MySQL Event evt_batalkan_pesanan_pending.
