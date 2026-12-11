<?php

namespace Rimba\Operation\Enums;

enum ActionVerb: string
{
    case View = 'view';
    case Author = 'author';
    case Plan = 'plan';
    case Execute = 'execute';
    case Operate = 'operate';
    case Verify = 'verify';
    case Approve = 'approve';
    case Administer = 'administer';
}
