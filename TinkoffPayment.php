<?php
class TinkoffPayment {
    private $terminalKey;
    private $secretKey;
    private $apiUrl = 'https://securepay.tinkoff.ru/v2/';
    
    public function __construct($terminalKey, $secretKey) {
        $this->terminalKey = $terminalKey;
        $this->secretKey = $secretKey;
    }
    
    public function init($amount, $orderId, $description, $customer = []) {
        $data = [
            'TerminalKey' => $this->terminalKey,
            'Amount' => $amount,
            'OrderId' => $orderId,
            'Description' => $description,
            'Language' => 'ru'
        ];
        
        if (!empty($customer)) {
            $data['DATA'] = [
                'Email' => $customer['email'] ?? '',
                'Phone' => $customer['phone'] ?? '',
                'Name' => $customer['name'] ?? ''
            ];
            
            $data['Receipt'] = [
                'Email' => $customer['email'] ?? '',
                'Phone' => $customer['phone'] ?? '',
                'Taxation' => 'usn_income',
                'Items' => [
                    [
                        'Name' => $description,
                        'Price' => $amount,
                        'Quantity' => 1,
                        'Amount' => $amount,
                        'Tax' => 'none'
                    ]
                ]
            ];
        }
        
        $data['Token'] = $this->generateToken($data);
        
        return $this->sendRequest('Init', $data);
    }
    
    private function generateToken($params) {
        unset($params['Token']);
        ksort($params);
        
        $values = '';
        foreach ($params as $key => $value) {
            if (is_array($value)) {
                $values .= json_encode($value, JSON_UNESCAPED_UNICODE);
            } else {
                $values .= (string)$value;
            }
        }
        
        return hash('sha256', $values . $this->secretKey);
    }
    
    private function sendRequest($method, $data) {
        $ch = curl_init($this->apiUrl . $method);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data, JSON_UNESCAPED_UNICODE));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            return ['Success' => false, 'Message' => 'HTTP Error: ' . $httpCode];
        }
        
        return json_decode($response, true);
    }
}
?>