<?php

namespace App\Pay\HashPay\Impl;

use App\Entity\PayEntity;
use App\Pay\Base;
use App\Pay\HashPay\Impl\HashPayClient;
use App\Pay\Pay as PayType;
use App\Exception\JSONException;

class Pay extends Base
{
    public function trade(): PayEntity
    {
        try {
            $callbackUrl = (string)($this->config['callback_url'] ?? '');
            if ($callbackUrl === '') {
                throw new \RuntimeException('HashPay 回调地址未配置，请在支付接口后台填写');
            }

            $client = new HashPayClient($this->config);
            $result = $client->createOrder(
                $this->tradeNo,
                $this->amount,
                'CNY',
                (string)($this->config['description'] ?? 'Order') . ' ' . $this->tradeNo,
                $callbackUrl
            );

            $checkoutUrl = trim((string)($result['checkoutUrl'] ?? ''));
            if ($checkoutUrl === '' || !preg_match('~^https://~i', $checkoutUrl)) {
                throw new \RuntimeException('HashPay 未返回有效收银台地址');
            }

            $remoteId = (string)($result['order']['id'] ?? '');
            $this->log('创建订单成功 trade_no=' . $this->tradeNo . ' hashpay_order=' . $remoteId);

            $entity = new PayEntity();
            $entity->setType(PayType::TYPE_REDIRECT);
            $entity->setUrl($checkoutUrl);
            $entity->setOption(['hashpay_order_id' => $remoteId]);
            return $entity;
        } catch (\Throwable $e) {
            $this->log('创建订单失败 trade_no=' . $this->tradeNo . ' error=' . $e->getMessage());
            throw new JSONException('HashPay 下单失败：' . $e->getMessage());
        }
    }
}
