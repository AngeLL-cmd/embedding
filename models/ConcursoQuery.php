<?php

namespace app\models;

/**
 * This is the ActiveQuery class for [[Concurso]].
 *
 * @see Concurso
 */
class ConcursoQuery extends \yii\db\ActiveQuery
{
    /*public function active()
    {
        return $this->andWhere('[[status]]=1');
    }*/

    /**
     * {@inheritdoc}
     * @return Concurso[]|array
     */
    public function all($db = null)
    {
        return parent::all($db);
    }

    /**
     * {@inheritdoc}
     * @return Concurso|array|null
     */
    public function one($db = null)
    {
        return parent::one($db);
    }
}
