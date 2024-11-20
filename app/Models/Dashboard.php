<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\FinancialTransaction;

class Dashboard extends Model
{
    use HasFactory;

    public static function getTransactionAmount($date)  
    {  
        return FinancialTransaction::whereDate('transaction_date', $date)  
                                   ->whereIn('status', [1, 2, 3])  
                                   ->sum('transaction_amount');  
    }  

    public static function getIncomeRangeAmount($startDate, $endDate)  
    {  
        return FinancialTransaction::whereBetween('transaction_date', [$startDate, $endDate])  
                                   ->whereIn('status', [1, 2, 3])  
                                   ->sum('transaction_amount');  
    }   
    
    public static function getOutTransAmountByRange($startDate, $endDate) // getRangeOutTransonAmount  
    {  
        return FinancialTransaction::whereBetween('transaction_date', [$startDate, $endDate])  
                                   ->whereIn('status', [4, 5])  
                                   ->sum('transaction_amount');  
    }   

    public static function getOutTransactionAmount($date) // getOutTransAmount  
    {  
        return FinancialTransaction::whereDate('transaction_date', $date)  
                                ->whereIn('status', [4, 5])  
                                ->sum('transaction_amount');  
    }  
}