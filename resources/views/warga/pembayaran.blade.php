<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pembayaran Midtrans</title>
    <script
        src="{{ $snapJsUrl }}"
        data-client-key="{{ $clientKey }}"
    ></script>
    <style>
        body {
            align-items: center;
            background: #f3f6fb;
            color: #172033;
            display: flex;
            font-family: Arial, sans-serif;
            justify-content: center;
            margin: 0;
            min-height: 100vh;
            padding: 24px;
        }

        .checkout {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 12px 36px rgb(23 32 51 / 10%);
            max-width: 440px;
            padding: 32px;
            width: 100%;
        }

        .amount {
            font-size: 1.8rem;
            font-weight: 700;
            margin: 12px 0 24px;
        }

        button {
            background: #2563eb;
            border: 0;
            border-radius: 8px;
            color: #fff;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 700;
            padding: 13px 18px;
            width: 100%;
        }

        button:disabled {
            cursor: wait;
            opacity: .7;
        }

        .back {
            color: #475569;
            display: block;
            margin-top: 18px;
            text-align: center;
        }

        #payment-message {
            line-height: 1.5;
            margin-bottom: 0;
        }
    </style>
</head>
<body>
    <main class="checkout">
        <h1>Konfirmasi pembayaran</h1>
        <p>{{ $entry->judul }}</p>
        <p class="amount">Rp {{ number_format($entry->jumlah, 0, ',', '.') }}</p>
        <button id="pay-button" type="button">Bayar Sekarang</button>
        <p id="payment-message" role="status" aria-live="polite"></p>
        <a class="back" href="{{ route('dashboard') }}">Kembali ke beranda</a>
    </main>

    <script>
        const payButton = document.getElementById('pay-button');
        const paymentMessage = document.getElementById('payment-message');
        const snapToken = @json($snapToken);

        payButton.addEventListener('click', function () {
            if (!window.snap) {
                paymentMessage.textContent = 'Layanan pembayaran belum termuat. Muat ulang halaman dan coba lagi.';
                return;
            }

            payButton.disabled = true;
            window.snap.pay(snapToken, {
                onSuccess: function () {
                    paymentMessage.textContent = 'Pembayaran berhasil. Status akan diperbarui setelah konfirmasi Midtrans.';
                    payButton.disabled = false;
                },
                onPending: function () {
                    paymentMessage.textContent = 'Pembayaran menunggu penyelesaian.';
                    payButton.disabled = false;
                },
                onError: function () {
                    paymentMessage.textContent = 'Pembayaran gagal. Silakan coba lagi.';
                    payButton.disabled = false;
                },
                onClose: function () {
                    paymentMessage.textContent = 'Jendela pembayaran ditutup. Anda dapat melanjutkan pembayaran.';
                    payButton.disabled = false;
                }
            });
        });
    </script>
</body>
</html>
