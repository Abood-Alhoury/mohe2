<?php

namespace App\Models\Builders;

use App\Models\ApplicationRequestType;
use App\Models\ApplicationStatus;
use Illuminate\Database\Eloquent\Builder;

class ApplicationBuilder extends Builder
{
    public function where($column, $operator = null, $value = null, $boolean = 'and')
    {
        if (func_num_args() === 2) {
            $value = $operator;
            $operator = '=';
        }

        $isStatusCol = in_array($column, ['status', 'applications.status'], true);
        $isTypeCol = in_array($column, ['request_type', 'applications.request_type'], true);

        if ($isStatusCol && is_string($value) && !is_numeric($value)) {
            $lowerOp = strtolower(trim((string) $operator));
            if ($value === 'إنتاج علمي' || $value === 'بانتظار لجنة الإنتاج العلمي') {
                $statusId = ApplicationStatus::idByName('بانتظار لجنة إنتاج علمي') ?? 5;
                return parent::where($column, $operator, $statusId, $boolean);
            }
            if ($lowerOp === 'like') {
                $ids = ApplicationStatus::idsMatchingLike($value);
                return parent::whereIn($column, $ids, $boolean);
            } elseif ($lowerOp === 'not like') {
                $ids = ApplicationStatus::idsMatchingLike($value);
                return parent::whereNotIn($column, $ids, $boolean);
            } else {
                $statusId = ApplicationStatus::idByName($value);
                if ($statusId) {
                    return parent::where($column, $operator, $statusId, $boolean);
                }
            }
        }

        if ($isTypeCol && is_string($value) && !is_numeric($value)) {
            $lowerOp = strtolower(trim((string) $operator));
            if ($value === 'دكتوراه خارجية') {
                $typeId = ApplicationRequestType::idByName('دكتورة خارجية') ?? 7;
                return parent::where($column, $operator, $typeId, $boolean);
            }
            if ($value === 'دكتوراه داخلية' || $value === 'دكتوراه داخلي' || $value === 'دكتوراه سورية') {
                $typeId = ApplicationRequestType::idByName('دكتورة داخلي') ?? 3;
                return parent::where($column, $operator, $typeId, $boolean);
            }
            if ($lowerOp === 'like') {
                $ids = ApplicationRequestType::idsMatchingLike($value);
                return parent::whereIn($column, $ids, $boolean);
            } elseif ($lowerOp === 'not like') {
                $ids = ApplicationRequestType::idsMatchingLike($value);
                return parent::whereNotIn($column, $ids, $boolean);
            } else {
                $typeId = ApplicationRequestType::idByName($value);
                if ($typeId) {
                    return parent::where($column, $operator, $typeId, $boolean);
                }
            }
        }

        return parent::where($column, $operator, $value, $boolean);
    }

    public function whereIn($column, $values, $boolean = 'and', $not = false)
    {
        if ($column === 'status' || $column === 'applications.status') {
            $transformed = [];
            foreach ($values as $val) {
                if (is_string($val) && !is_numeric($val)) {
                    if ($val === 'إنتاج علمي' || $val === 'بانتظار لجنة الإنتاج العلمي') {
                        $id = ApplicationStatus::idByName('بانتظار لجنة إنتاج علمي') ?? 5;
                    } else {
                        $id = ApplicationStatus::idByName($val);
                    }
                    if ($id) {
                        $transformed[] = $id;
                    }
                } else {
                    $transformed[] = $val;
                }
            }
            return parent::whereIn($column, $transformed, $boolean, $not);
        }

        if ($column === 'request_type' || $column === 'applications.request_type') {
            $transformed = [];
            foreach ($values as $val) {
                if (is_string($val) && !is_numeric($val)) {
                    if ($val === 'دكتوراه خارجية') {
                        $id = ApplicationRequestType::idByName('دكتورة خارجية') ?? 7;
                    } elseif ($val === 'دكتوراه داخلية' || $val === 'دكتوراه داخلي' || $val === 'دكتوراه سورية') {
                        $id = ApplicationRequestType::idByName('دكتورة داخلي') ?? 3;
                    } else {
                        $id = ApplicationRequestType::idByName($val);
                    }
                    if ($id) {
                        $transformed[] = $id;
                    }
                } else {
                    $transformed[] = $val;
                }
            }
            return parent::whereIn($column, $transformed, $boolean, $not);
        }

        return parent::whereIn($column, $values, $boolean, $not);
    }

    public function whereNotIn($column, $values, $boolean = 'and')
    {
        return $this->whereIn($column, $values, $boolean, true);
    }
}
