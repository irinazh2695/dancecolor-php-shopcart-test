<?php

namespace app\models;

use DateTimeImmutable;
use DateTimeZone;
use yii\web\BadRequestHttpException;
use yii\web\UnprocessableEntityHttpException;

/**
 * @property int $id
 * @property string $code
 * @property int $value
 * @property bool $is_active
 * @property string|null $expires_at Дата окончания действия промокода; `null` если действует бессрочно
 * @property int $amount_min Минимальная сумма заказа. Если минимальная сумма не задана, значение будет 0
 */
class Promocode extends \yii\db\ActiveRecord
{
	/**
	 * Промокод из запроса корзины.
	 * Если промокод введён, но не существует, неактивен или истёк — ошибка 422.
	 * Проверку amount_min делает контроллер, когда известна сумма товаров.
	 */
	public static function findActive(?string $code, DateTimeImmutable $now): ?Promocode
	{
		if ($code === null) {
			return null;
		}
		if (!is_string($code) || trim($code) === '') {
			throw new BadRequestHttpException('Поле "promocode" должно быть строкой или null.');
		}

		$promocode = self::findOne(['code' => trim($code)]);
		if ($promocode === null || !(int)$promocode->is_active) {
			throw new UnprocessableEntityHttpException('Промокод не найден или неактивен.');
		}

		if ($promocode->expires_at !== null) {
			$expiresAt = new DateTimeImmutable($promocode->expires_at, new DateTimeZone('Europe/Moscow'));
			if ($expiresAt < $now) {
				throw new UnprocessableEntityHttpException('Срок действия промокода истёк.');
			}
		}

		return $promocode;
	}
}