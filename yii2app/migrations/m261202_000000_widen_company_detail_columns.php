<?php

use yii\db\Migration;

/**
 * Class m261202_000000_widen_company_detail_columns
 * Memperlebar kolom pada tabel companies, profiles, shareholders, commisioners,
 * dan directors agar data emiten asli dari IDX tidak terpotong.
 */
class m261202_000000_widen_company_detail_columns extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->alterColumn('{{%companies}}', 'name', $this->string(200)->notNull());

        $this->alterColumn('{{%profiles}}', 'hq_phone', $this->string(100)->notNull());
        $this->alterColumn('{{%profiles}}', 'hq_fax', $this->string(100)->notNull());
        $this->alterColumn('{{%profiles}}', 'website', $this->string(255)->notNull());
        $this->alterColumn('{{%profiles}}', 'started_operation', $this->string(20)->notNull());
        $this->alterColumn('{{%profiles}}', 'associated_companies', $this->text()->notNull());

        $this->alterColumn('{{%shareholders}}', 'name', $this->string(200)->notNull());

        $this->alterColumn('{{%commisioners}}', 'name', $this->string(200)->notNull());
        $this->alterColumn('{{%commisioners}}', 'job_desc', $this->string(100)->notNull());

        $this->alterColumn('{{%directors}}', 'name', $this->string(200)->notNull());
        $this->alterColumn('{{%directors}}', 'job_desc', $this->string(100)->notNull());
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->alterColumn('{{%directors}}', 'job_desc', $this->string(40)->notNull());
        $this->alterColumn('{{%directors}}', 'name', $this->string(100)->notNull());

        $this->alterColumn('{{%commisioners}}', 'job_desc', $this->string(30)->notNull());
        $this->alterColumn('{{%commisioners}}', 'name', $this->string(100)->notNull());

        $this->alterColumn('{{%shareholders}}', 'name', $this->string(100)->notNull());

        $this->alterColumn('{{%profiles}}', 'associated_companies', $this->string(100)->notNull());
        $this->alterColumn('{{%profiles}}', 'started_operation', $this->char(4)->notNull());
        $this->alterColumn('{{%profiles}}', 'website', $this->string(100)->notNull());
        $this->alterColumn('{{%profiles}}', 'hq_fax', $this->string(40)->notNull());
        $this->alterColumn('{{%profiles}}', 'hq_phone', $this->string(40)->notNull());

        $this->alterColumn('{{%companies}}', 'name', $this->string(100)->notNull());
    }
}
