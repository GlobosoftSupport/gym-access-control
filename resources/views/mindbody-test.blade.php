<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MindBody -> SkipCash Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; }
        .container { max-width: 800px; }
        button { padding: 10px 20px; margin: 5px; background: #007bff; color: white; border: none; border-radius: 3px; cursor: pointer; }
        .result { margin-top: 10px; padding: 10px; background: #f8f9fa; border-radius: 3px; white-space: pre-wrap; }
    </style>
</head>
<body>
    <div class="container">
        <h1>MindBody → SkipCash Integration Test</h1>
        <p>Click the button to simulate a MindBody payment request. The server will create a SkipCash payment and then simulate the SkipCash webhook (signed).</p>

        <div>
            <label>MindBody Client ID: <input id="client_id" value="MB_001" /></label>
        </div>
        <div>
            <label>Amount: <input id="amount" value="49.99" /></label>
        </div>
        <div>
            <button id="sendBtn">Send Test Payment Request</button>
        </div>

        <div id="result" class="result"></div>
    </div>

    <script>
        document.getElementById('sendBtn').addEventListener('click', async function () {
            const clientId = document.getElementById('client_id').value;
            const amount = parseFloat(document.getElementById('amount').value);
            const resultDiv = document.getElementById('result');
            resultDiv.textContent = 'Running test...';

            try {
                const resp = await fetch('/test/mindbody/send', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ client_id: clientId, amount: amount })
                });

                const json = await resp.json();
                resultDiv.textContent = JSON.stringify(json, null, 2);
            } catch (err) {
                resultDiv.textContent = 'Error: ' + err.message;
            }
        });
    </script>
</body>
</html>
