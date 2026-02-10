<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "allocations_in_product".
 *
 * @property int $id
 * @property int|null $product_id
 * @property int|null $allocation_id
 * @property int|null $count
 *
 * @property Apportion $allocation
 * @property ProductInOrder $product
 */
class AllocationInProduct extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'allocations_in_product';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['product_id', 'allocation_id', 'count'], 'integer'],
            [['allocation_id'], 'exist', 'skipOnError' => true, 'targetClass' => Apportion::class, 'targetAttribute' => ['allocation_id' => 'id']],
            [['product_id'], 'exist', 'skipOnError' => true, 'targetClass' => ProductInOrder::class, 'targetAttribute' => ['product_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'product_id' => 'Product ID',
            'allocation_id' => 'Allocation ID',
            'count' => 'Count',
        ];
    }

    /**
     * Gets query for [[Allocation]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAllocation()
    {
        return $this->hasOne(Apportion::class, ['id' => 'allocation_id']);
    }

    /**
     * Gets query for [[Product]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getProduct()
    {
        return $this->hasOne(ProductInOrder::class, ['id' => 'product_id']);
    }
}
