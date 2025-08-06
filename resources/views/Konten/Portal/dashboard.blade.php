@extends('Index/app')

@push('head-script')
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/typeahead-js/typeahead.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/apex-charts/apex-charts.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/sweetalert2/sweetalert2.css" />    
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/css/pages/card-analytics.css" />    
@endpush

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
  <div class="row">
    <div class="col-lg-12 mb-4 order-0">
        <div class="card">
            <div class="row align-items-end">
                <div class="col-sm-12 text-center text-sm-left"> <!-- Mengubah lebar kolom menjadi 12 -->
                    <div class="card-body pb-4 px-4 px-md-4">
                        <img src="{{ asset('assets/img/illustrations/dashboard.jpg') }}" class="img-fluid" alt="View Badge User"/>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

  <div class="row">
    <div class="col-md-12 col-lg-4 mb-4">
      <div class="card">
        <div class="d-flex align-items-end row">
          <div class="col-8">
            <div class="card-body">
              <h6 class="card-title mb-1 text-nowrap">
                @if ($income > $incomeTotalYes)
                  Selamat
                @elseif ($income < $incomeTotalYes)
                  Semangat
                @else
                  Selamat
                @endif {{$users->fullname}}</h6>
              <small class="d-block mb-3 text-nowrap">
                  Pendapatan Hari Ini 
                @if ($income > $incomeTotalYes)
                  Lebih Besar dari
                @elseif ($income < $incomeTotalYes)
                  Lebih Kecil dari
                @else
                  Sama dengan
                @endif
                  Kemarin
              </small>
              <h5 class="card-title text-{{ $income > $incomeTotalYes ? 'success' : 'danger' }} mb-1">Rp. {{ number_format($income, 0) }},-</h5>
              @if($incomeTotalYes != 0)
                  <?php $increasePercentage = (($income - $incomeTotalYes) / $incomeTotalYes) * 100; ?>
              @else
                  <?php $increasePercentage = 100;?>
              @endif
              <small class="d-block mb-4 pb-1 text-muted">{{ round($increasePercentage, 2) }}% {{ $income > $incomeTotalYes ? 'Peningkatan' : 'Penururnan' }}</small>
              <a href="{{ route('office.laporan.harian') }}" class="btn btn-sm btn-{{ $income > $incomeTotalYes ? 'success' : 'danger' }}">Lihat Laporan</a>
            </div>
          </div>
          <div class="col-4 pt-3 ps-0">
            <img
            src="{{ asset('assets') }}/img/illustrations/{{ $income > $incomeTotalYes ? 'profit.png' : 'loss.png' }}"
              width="120"
              height="140"
              class="rounded-start"
              alt="View Sales" />
          </div>
        </div>
      </div>
    </div>
    <!-- Pemasukan & Pengeluaran -->
    <div class="col-lg-8 mb-4">
      <div class="card">
        <div class="card-body row g-4">
          <div class="col-md-6 pe-md-4 card-separator">
            <div class="card-title d-flex align-items-start justify-content-between">
              <h5 class="mb-0">Pemasukan</h5>
              <small>Mingguan</small>
            </div>
            <div class="d-flex justify-content-between">
              <div class="mt-auto">
                <h4 class="mb-2">{{number_format($incomeWeekly,0)}},-</h4>
                @php
                if ($incomeLastWeek != 0) {
                    $percentChange = ($incomeWeekly - $incomeLastWeek) / $incomeLastWeek * 100;
                } else {
                    $percentChange = 0; // Atau nilai default yang Anda tentukan
            }
            
            $arrowIcon = $percentChange >= 0 ? 'bx bx-up-arrow-alt' : 'bx bx-down-arrow-alt';
            $textColorClass = $percentChange >= 0 ? 'text-success' : 'text-danger';
            @endphp
            
            <small class="{{ $textColorClass }} text-nowrap fw-medium"><i class="{{ $arrowIcon }}"></i> {{ number_format($percentChange, 2) }}%</small>
            
              </div>
              <div id="pendapatanChart"></div>
            </div>
          </div>
          <div class="col-md-6 ps-md-4">
            <div class="card-title d-flex align-items-start justify-content-between">
              <h5 class="mb-0">Pengeluaran</h5>
              <small>Mingguan</small>
            </div>
            <div class="d-flex justify-content-between">
              <div class="mt-auto">
                <h4 class="mb-2">{{number_format($outcomeWeekly,0)}},-</h4>
                @php
                if ($outcomelastWeek != 0) {
                    $percentCha = ($outcomeWeekly - $outcomelastWeek) / $outcomelastWeek * 100;
                } else {
                    $percentCha = 0; // Atau nilai default yang Anda tentukan
                }
                
                $arrowIon = $percentCha >= 0 ? 'bx bx-up-arrow-alt' : 'bx bx-down-arrow-alt';
                $textColor = $percentCha <= 0 ? 'text-success' : 'text-danger';
                @endphp
                
                <small class="{{ $textColor }} text-nowrap fw-medium"><i class="{{ $arrowIon }}"></i> {{ number_format($percentCha, 2) }}%</small>
              </div>
              <div id="pengeluaranChart"></div>
            </div>
          </div>
        </div>
      </div>
    </div>   
    <div class="col-md-12 col-lg-4">
      <div class="row">     
        <div class="col-lg-6 col-md-3 col-6 mb-4">
          <div class="card">
            <div class="card-body">
              <div class="card-title d-flex align-items-start justify-content-between">
                <div class="avatar flex-shrink-0">
                  <img
                    src="{{ asset('assets') }}/img/icons/unicons/wallet.png"
                    alt="Credit Card"
                    class="rounded" />
                </div>
                <div class="dropdown">
                  <button
                    class="btn p-0"
                    type="button"
                    id="cardOpt6"
                    data-bs-toggle="dropdown"
                    aria-haspopup="true"
                    aria-expanded="false">
                    <i class="bx bx-dots-vertical-rounded"></i>
                  </button>
                  <div class="dropdown-menu" aria-labelledby="cardOpt6">
                    <a class="dropdown-item" href="{{ url('/laporan/bulanan') }}?startDate={{ date('Y-m-d', strtotime($startingMonth)) }}&endDate={{ date('Y-m-d', strtotime($endMonth)) }}" target="_blank">Lihat Laporan</a>
                  </div>
                </div>
              </div>
              <span class="d-block">Margin {{$bulan}}</span>
              <h6 class="card-title mb-1">Rp. {{ number_format($marginMonthly, 0, ',', '.') }}</h6>   
              @php
              if ($incomeThisMonth > 0) {
                  $marginPercentage = ($incomeThisMonth - $outcomeMountly) / $incomeThisMonth * 100;
              } else {
                  $marginPercentage = 0;
              }
              @endphp
              
            <div id="marginChart" class="mb-2"></div>
            </div>
          </div>
        </div>  
        <div class="col-lg-6 col-md-3 col-6 mb-4">
          <div class="card">
            <div class="card-body">
              <div class="card-title d-flex align-items-start justify-content-between">
                <div class="avatar flex-shrink-0">
                  <img
                    src="{{ asset('assets') }}/img/icons/unicons/wallet-up-round.png"
                    alt="Credit Card"
                    class="rounded" />
                </div>
                <div class="dropdown">
                  <button
                    class="btn p-0"
                    type="button"
                    id="cardOpt6"
                    data-bs-toggle="dropdown"
                    aria-haspopup="true"
                    aria-expanded="false">
                    <i class="bx bx-dots-vertical-rounded"></i>
                  </button>
                  <div class="dropdown-menu" aria-labelledby="cardOpt6">
                    <a class="dropdown-item" href="{{ url('/laporan/bulanan') }}?startDate={{ date('Y-m-d', strtotime($startingMonth)) }}&endDate={{ date('Y-m-d', strtotime($endMonth)) }}" target="_blank">Lihat Laporan</a>
                  </div>
                </div>
              </div>
              <span class="d-block">Kas {{$bulan}}</span>
              <h6 class="card-title mb-1">Rp. {{ number_format($sisaSaldo, 0, ',', '.') }}</h6>   
                @php
                  $sisaSaldoPercentage = ($sisaSaldoPast == 0) ? 0 : (($sisaSaldo - $sisaSaldoPast) / $sisaSaldoPast) * 100;
                @endphp
              <div id="outcomeChart" class="mb-2"></div>
            </div>
          </div>
        </div>
      
        <div class="col-lg-6 col-md-3 col-6 mb-4">
          <div class="card">
            <div class="card-body">
              <div class="card-title d-flex align-items-start justify-content-between">
                <div class="avatar flex-shrink-0">
                  <img
                    src="{{ asset('assets') }}/img/icons/unicons/wallet-info.png"
                    alt="Credit Card"
                    class="rounded" />
                </div>
                <div class="dropdown">
                  <button
                    class="btn p-0"
                    type="button"
                    id="cardOpt6"
                    data-bs-toggle="dropdown"
                    aria-haspopup="true"
                    aria-expanded="false">
                    <i class="bx bx-dots-vertical-rounded"></i>
                  </button>
                  <div class="dropdown-menu" aria-labelledby="cardOpt6">                    
                    <a class="dropdown-item" href="{{ url('/laporan/tahunan') }}?startDate={{ date('Y-m-d', strtotime($startingYear)) }}&endDate={{ date('Y-m-d', strtotime($endingYear)) }}" target="_blank">Lihat Laporan</a>
                  </div>
                </div>
              </div>
              <span class="d-block">Penjualan {{$currentYear}}</span>
              <h5 class="card-title mb-1">{{ number_format($totalInvPaidYear, 0, ',', '.') }},-</h5>       
              @php
                $incomeYearlyPercentage = ($totalInvPaidLastYear == 0) ? 0 : (($totalInvPaidYear - $totalInvPaidLastYear) / $totalInvPaidLastYear) * 100;
                $iconClass = ($incomeYearlyPercentage >= 0) ? 'bx bx-up-arrow-alt text-success' : 'bx bx-down-arrow-alt text-danger';
                $percentage = number_format(abs($incomeYearlyPercentage), 2);
                $arrow = ($incomeYearlyPercentage >= 0) ? '+' : '-';
              @endphp
              
              <small class="fw-medium"><i class="{{ $iconClass }}"></i> {{ $arrow }}{{ $percentage }}%</small>
          
            </div>
          </div>
        </div>
        <div class="col-lg-6 col-md-3 col-6 mb-4">
          <div class="card">
            <div class="card-body">
              <div class="card-title d-flex align-items-start justify-content-between">
                <div class="avatar flex-shrink-0">
                  <img
                    src="{{ asset('assets') }}/img/icons/unicons/inv-danger.png"
                    alt="Credit Card"
                    class="rounded" />
                </div>
                <div class="dropdown">
                  <button
                    class="btn p-0"
                    type="button"
                    id="cardOpt6"
                    data-bs-toggle="dropdown"
                    aria-haspopup="true"
                    aria-expanded="false">
                    <i class="bx bx-dots-vertical-rounded"></i>
                  </button>
                  <div class="dropdown-menu" aria-labelledby="cardOpt6">                    
                    <a class="dropdown-item" href="{{ url('/laporan/tahunan') }}?startDate={{ date('Y-m-d', strtotime($startingYear)) }}&endDate={{ date('Y-m-d', strtotime($endingYear)) }}" target="_blank">Lihat Laporan</a>
                  </div>
                </div>
              </div>
              <span class="d-block">Bon {{$currentYear}}</span>
              <h5 class="card-title mb-1">{{ number_format($totalBonYearly, 0, ',', '.') }},-</h5>       
              @php                
                $bonYearlyPercentage  = ($totalBonYearly == 0) ? 0 : ($totalBonYearly / 50000000) * 100;       
                $iconClassBon         = ($bonYearlyPercentage >= 0) ? 'bx bx-up-arrow-alt text-danger' : 'bx bx-down-arrow-alt text-success';
                $percentageBon        = number_format(abs($bonYearlyPercentage), 2);
                $arrowBon             = ($bonYearlyPercentage >= 0) ? '+' : '-';
              @endphp            
              <small class="fw-medium"><i class="{{ $iconClassBon }}"></i> {{ $arrowBon }}{{ $percentageBon }}%</small>  
            </div>
          </div>
        </div>
      </div>
    </div>    

    <div class="col-md-12 col-lg-4">
      <div class="row">
        <div class="col-lg-6 col-md-3 col-6 mb-4">
          <div class="card">
            <div class="card-body">
              <div class="card-title d-flex align-items-start justify-content-between">
                <div class="avatar flex-shrink-0">
                  <img
                    src="{{ asset('assets') }}/img/icons/unicons/inv-success.png"
                    alt="Credit Card"
                    class="rounded" />
                </div>
                <div class="dropdown">
                  <button class="btn p-0" type="button" id="cardOpt6" data-bs-toggle="dropdown" aria-haspopup="true"aria-expanded="false"><i class="bx bx-dots-vertical-rounded"></i></button>
                  <div class="dropdown-menu" aria-labelledby="cardOpt6">
                    <a class="dropdown-item" href="{{ url('/laporan/bulanan') }}?startDate={{ date('Y-m-d', strtotime($startingMonth)) }}&endDate={{ date('Y-m-d', strtotime($endMonth)) }}" target="_blank">Lihat Laporan</a>
                  </div>
                </div>
              </div>
              <span class="d-block">Paid Inv {{$bulan}}</span>
              <h6 class="card-title mb-1">Rp. {{ number_format($totalInvPaid, 0, ',', '.') }}</h6>                            
                @php
                  $incomeMounthlyPercentage = ($totalInvMouthly == 0) ? 0 : ($totalInvPaid / $totalInvMouthly) * 100;
                @endphp                 
                <div id="incomeMonthlyChart" class="mb-2"></div>            
              </div>
          </div>
        </div>
        <div class="col-lg-6 col-md-3 col-6 mb-4">
          <div class="card">
            <div class="card-body">
              <div class="card-title d-flex align-items-start justify-content-between">
                <div class="avatar flex-shrink-0">
                  <img
                    src="{{ asset('assets') }}/img/icons/unicons/inv-danger.png"
                    alt="Credit Card"
                    class="rounded" />
                </div>
                <div class="dropdown">
                  <button
                    class="btn p-0"
                    type="button"
                    id="cardOpt6"
                    data-bs-toggle="dropdown"
                    aria-haspopup="true"
                    aria-expanded="false">
                    <i class="bx bx-dots-vertical-rounded"></i>
                  </button>
                  <div class="dropdown-menu" aria-labelledby="cardOpt6">
                    <a class="dropdown-item" href="{{ url('/laporan/bulanan') }}?startDate={{ date('Y-m-d', strtotime($startingMonth)) }}&endDate={{ date('Y-m-d', strtotime($endMonth)) }}" target="_blank">Lihat Laporan</a>
                  </div>
                </div>
              </div>
              @php
                $bonMonthlyPercentage = ($totalInvMouthly == 0) ? 0 : ($totalBonMonthly / $totalInvMouthly) * 100;
              @endphp                          
              <span class="d-block">Unpaid {{$bulan}}</span>
              <h6 class="card-title mb-1">Rp. {{ number_format($totalBonMonthly, 0, ',', '.') }}</h6>
              <div id="bonMonthlyChart" class="mb-2"></div>          
            </div>
          </div>
        </div>   
        <div class="col-lg-6 col-md-3 col-6 mb-4">
          <div class="card">
            <div class="card-body">
              <div class="card-title d-flex align-items-start justify-content-between">
                <div class="avatar flex-shrink-0">
                  <img
                    src="{{ asset('assets') }}/img/icons/unicons/wallet-info.png"
                    alt="Credit Card"
                    class="rounded" />
                </div>
                <div class="dropdown">
                  <button
                    class="btn p-0"
                    type="button"
                    id="cardOpt6"
                    data-bs-toggle="dropdown"
                    aria-haspopup="true"
                    aria-expanded="false">
                    <i class="bx bx-dots-vertical-rounded"></i>
                  </button>
                  <div class="dropdown-menu" aria-labelledby="cardOpt6">                    
                    <a class="dropdown-item" href="{{ url('/laporan/tahunan') }}?startDate={{ date('Y-m-d', strtotime($startingYear)) }}&endDate={{ date('Y-m-d', strtotime($endingYear)) }}" target="_blank">Lihat Laporan</a>       
                  </div>
                </div>
              </div>
              <span class="d-block">Invoice {{$currentYear}}</span>
              <h4 class="card-title mb-1">{{$invYear}} Invoice</h4>       
              @php
                $invYearlyPercentage = ($invLastYear == 0) ? 0 : (($invYear - $invLastYear) / $invLastYear) * 100;
                $iconClassInv = ($invYearlyPercentage >= 0) ? 'bx bx-up-arrow-alt text-success' : 'bx bx-down-arrow-alt text-danger';
                $percentageInv = number_format(abs($invYearlyPercentage), 2);
                $arrowInv = ($invYearlyPercentage >= 0) ? '+' : '-';
              @endphp
              <small class="fw-medium"><i class="{{ $iconClassInv }}"></i> {{ $arrowInv }}{{ $percentageInv }}%</small>
            </div>
          </div>
        </div>
        <div class="col-lg-6 col-md-3 col-6 mb-4">
          <div class="card">
            <div class="card-body">
              <div class="card-title d-flex align-items-start justify-content-between">
                <div class="avatar flex-shrink-0">
                  <img
                    src="{{ asset('assets') }}/img/icons/unicons/inv-danger.png"
                    alt="Credit Card"
                    class="rounded" />
                </div>
                <div class="dropdown">
                  <button
                    class="btn p-0"
                    type="button"
                    id="cardOpt1"
                    data-bs-toggle="dropdown"
                    aria-haspopup="true"
                    aria-expanded="false">
                    <i class="bx bx-dots-vertical-rounded"></i>
                  </button>
                  <div class="dropdown-menu dropdown-menu-end" aria-labelledby="cardOpt1">
                    <a class="dropdown-item" href="{{ url('/laporan/tahunan') }}?startDate={{ date('Y-m-d', strtotime($startingYear)) }}&endDate={{ date('Y-m-d', strtotime($endingYear)) }}" target="_blank">Lihat Laporan</a>
                  </div>
                </div>
              </div>
              <span class="d-block">Invoice Bon {{$currentYear}}</span>
              <h4 class="card-title mb-1">{{$invBonYear}} Invoice</h4>
              <small class="text-success fw-medium"><i class="bx bx-up-arrow-alt"></i> +28.14%</small>
            </div>
          </div>
        </div>
      </div>
    </div>
    <!--/ Conversion rate -->

    <div class="col-md-12 col-lg-4">
      <div class="row">  
          <div class="col-12 col-md-6 col-lg-12 mb-4">
            <div class="card">
              <div class="card-body">
                <div class="d-flex justify-content-between gap-3">
                  <div class="d-flex align-items-start flex-column justify-content-between">
                    <div class="card-title">
                      <h5 class="mb-0">Income Inv {{$bulan}}</h5>
                    </div>
                    <div class="d-flex justify-content-between">
                      <div class="mt-auto">
                        <h5 class="mb-0">{{ number_format($totalInvMouthly, 0, ',', '.') }}</h5>
                        @php
                        if ($totalInvLastMouth != 0) {
                            $percentChange = ($totalInvMouthly - $totalInvLastMouth) / $totalInvLastMouth * 100;
                        } else {
                            $percentChange = 0;
                        }
                        $arrowIcon = $percentChange >= 0 ? 'bx bx-up-arrow-alt' : 'bx bx-down-arrow-alt';
                        $textColorClass = $percentChange >= 0 ? 'text-success' : 'text-danger';
                        @endphp
                        <small class="{{ $textColorClass }} text-nowrap fw-medium"><i class="{{ $arrowIcon }}"></i> {{ number_format($percentChange, 2) }}%</small>
                      </div>
                    </div>
                    <span class="badge bg-label-secondary rounded-pill">{{$bulan}}</span>
                  </div>
                  <div id="pendapatanBarChart"></div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-12 col-md-6 col-lg-12 mb-4">
            <div class="card">
              <div class="card-body">
                <div class="d-flex justify-content-between gap-3">
                  <div class="d-flex align-items-start flex-column justify-content-between">
                    <div class="card-title">
                      <h5 class="mb-0">Margin Mingguan</h5>
                    </div>
                    <div class="d-flex justify-content-between">
                      <div class="mt-auto">
                        <h5 class="mb-0">{{ number_format($incomeWeekly, 0, ',', '.') }}</h5>
                        @php
                          if ($incomeLastWeek != 0) {
                                  $percentChange = ($incomeWeekly - $incomeLastWeek) / $incomeLastWeek * 100;
                              } else {
                                  $percentChange = 0; // Atau nilai default yang Anda tentukan
                          }
                          
                          $arrowIcon = $percentChange >= 0 ? 'bx bx-up-arrow-alt' : 'bx bx-down-arrow-alt';
                          $textColorClass = $percentChange >= 0 ? 'text-success' : 'text-danger';
                        @endphp
                    
                    <small class="{{ $textColorClass }} text-nowrap fw-medium"><i class="{{ $arrowIcon }}"></i> {{ number_format($percentChange, 2) }}%</small>
                      </div>
                    </div>
                    <span class="badge bg-label-secondary rounded-pill">{{$bulan}}</span>
                  </div>
                  <div id="marginBarChart"></div>
                </div>
              </div>
            </div>
          </div>
      </div>
    </div>
  </div>
  
  {{-- Data This Year --}}
    <div class="row">
      <div class="col-md-12 col-lg-8 mb-4">
        <div class="card">
          <div class="row row-bordered g-0">
            <div class="col-md-8">
              <div class="card-header">
                <h5 class="card-title mb-0">Total Income {{$currentYear}}</h5>
                <small class="card-subtitle">Ringkasan Pendapatan Tahun {{$currentYear}}</small>
              </div>
              <div class="card-body">
                <div id="totalIncomeChart"></div>
              </div>
            </div>
            <div class="col-md-4">
              <div class="card-header d-flex justify-content-between">
                <div>
                  <h5 class="card-title mb-0">Laporan {{$currentYear}}</h5>
                  <small class="card-subtitle">Monthly Avg. Rp. {{ number_format($rataIncome, 0) }},-</small>
                </div>              
              </div>
              <div class="card-body">
                <div class="report-list">
                  <div class="report-list-item rounded-2 mb-3">
                    <div class="d-flex align-items-start">
                      <div class="report-list-icon shadow-sm me-2">
                        <img
                          src="{{ asset('assets') }}/svg/icons/wallet-icon.svg"
                          width="22"
                          height="22"
                          alt="Wallet" />
                      </div>
                      <div class="d-flex justify-content-between align-items-end w-100 flex-wrap gap-2">
                        <div class="d-flex flex-column">
                          <span>Omset {{$currentYear}}</span>
                          <h5 class="mb-0">{{ number_format($incomeThisYear+$totalBonYearly, 0) }},-</h5>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="report-list-item rounded-2 mb-3">
                    <div class="d-flex align-items-start">
                      <div class="report-list-icon shadow-sm me-2">
                        <img
                          src="{{ asset('assets') }}/svg/icons/wallet.svg"
                          width="22"
                          height="22"
                          alt="Wallet" />
                      </div>
                      <div class="d-flex justify-content-between align-items-end w-100 flex-wrap gap-2">
                        <div class="d-flex flex-column">
                          <span>Pemasukan</span>
                          <h5 class="mb-0">{{ number_format($incomeThisYear, 0) }},-</h5>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="report-list-item rounded-2 mb-3">
                    <div class="d-flex align-items-start">
                      <div class="report-list-icon shadow-sm me-2">
                        <img                      
                          src="{{ asset('assets') }}/img/icons/unicons/outcome.png"
                          width="22"
                          height="22"
                          alt="Pengeluaran" />
                      </div>
                      <div class="d-flex justify-content-between align-items-end w-100 flex-wrap gap-2">
                        <div class="d-flex flex-column">
                          <span>Pengeluaran</span>
                          <h5 class="mb-0">{{ number_format($outcomeYear, 0) }},-</h5>
                        </div>                     
                      </div>
                    </div>
                  </div>
                  <div class="report-list-item rounded-2">
                    <div class="d-flex align-items-start">
                      <div class="report-list-icon shadow-sm me-2">
                        <img                      
                          src="{{ asset('assets') }}/img/icons/unicons/margin.png"
                          width="22"
                          height="22"
                          alt="Margin" />
                      </div>
                      <div class="d-flex justify-content-between align-items-end w-100 flex-wrap gap-2">
                        <div class="d-flex flex-column">
                      
                          <span>Margin</span>
                          <h5 class="mb-0">{{ number_format($marginYear, 0) }},-</h5>
                        </div>                    
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <!--/ Total Income -->
      </div>
      <div class="col-md-12 col-lg-4 mb-4">
        <div class="card h-100">
          <div class="card-header d-flex align-items-center justify-content-between">
            <h5 class="card-title m-0 me-2">Grafik Invoice {{$currentYear}}</h5>         
          </div>
          <div class="card-body">
            <div class="d-flex justify-content-start">
              <div class="d-flex pe-4">
                <div class="me-3">
                  <span class="badge bg-label-success p-2"><i class="bx bx-wallet text-success"></i></span>
                </div>
                <div>
                  <h5 class="card-title mb-1">{{ number_format($totalInvPaidYear, 0, ',', '.') }},-</h5>     
                  <small>Paid</small>
                </div>
              </div>
              <div class="d-flex">
                <div class="me-3">
                  <span class="badge bg-label-danger p-2"
                    ><i class="bx bx-dollar text-danger"></i
                  ></span>
                </div>
                <div>
                  <h5 class="card-title mb-1">{{ number_format($totalBonYearly, 0, ',', '.') }}</h5>
                  <small>Unpaid</small>
                </div>
              </div>
            </div>
            <div id="totalBalanceChart" class="border-bottom mb-3"></div>
            
          </div>
        </div>
      </div>
      <!--/ Total Income -->
    </div>
  {{-- Data This Year --}}

  {{-- Data Last Year --}}
    <div class="row">
      <div class="col-md-12 col-lg-8 mb-4">
        <div class="card">
          <div class="row row-bordered g-0">
            <div class="col-md-8">
              <div class="card-header">
                <h5 class="card-title mb-0">Total Income {{$lastYear}}</h5>
                <small class="card-subtitle">Ringkasan Pendapatan Tahun {{$lastYear}}</small>
              </div>
              <div class="card-body">
                <div id="totalIncomeChartlast"></div>
              </div>
            </div>
            <div class="col-md-4">
              <div class="card-header d-flex justify-content-between">
                <div>
                  <h5 class="card-title mb-0">Laporan {{$lastYear}}</h5>
                  <small class="card-subtitle">Monthly Avg. Rp. {{ number_format($rataIncomeLast, 0) }},-</small>
                </div>              
              </div>
              <div class="card-body">
                <div class="report-list">
                  <div class="report-list-item rounded-2 mb-3">
                    <div class="d-flex align-items-start">
                      <div class="report-list-icon shadow-sm me-2">
                        <img
                          src="{{ asset('assets') }}/svg/icons/wallet-icon.svg"
                          width="22"
                          height="22"
                          alt="Wallet" />
                      </div>
                      <div class="d-flex justify-content-between align-items-end w-100 flex-wrap gap-2">
                        <div class="d-flex flex-column">
                          <span>Omset {{$lastYear}}</span>
                          <h5 class="mb-0">{{ number_format($incomeLastYear+$totalBonLastYear, 0) }},-</h5>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="report-list-item rounded-2 mb-3">
                    <div class="d-flex align-items-start">
                      <div class="report-list-icon shadow-sm me-2">
                        <img
                          src="{{ asset('assets') }}/svg/icons/wallet.svg"
                          width="22"
                          height="22"
                          alt="Wallet" />
                      </div>
                      <div class="d-flex justify-content-between align-items-end w-100 flex-wrap gap-2">
                        <div class="d-flex flex-column">
                          <span>Pemasukan</span>
                          <h5 class="mb-0">{{ number_format($incomeLastYear, 0) }},-</h5>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="report-list-item rounded-2 mb-3">
                    <div class="d-flex align-items-start">
                      <div class="report-list-icon shadow-sm me-2">
                        <img                      
                          src="{{ asset('assets') }}/img/icons/unicons/outcome.png"
                          width="22"
                          height="22"
                          alt="Pengeluaran" />
                      </div>
                      <div class="d-flex justify-content-between align-items-end w-100 flex-wrap gap-2">
                        <div class="d-flex flex-column">
                          <span>Pengeluaran</span>
                          <h5 class="mb-0">{{ number_format($outcomeLastYear, 0) }},-</h5>
                        </div>                     
                      </div>
                    </div>
                  </div>
                  <div class="report-list-item rounded-2">
                    <div class="d-flex align-items-start">
                      <div class="report-list-icon shadow-sm me-2">
                        <img                      
                          src="{{ asset('assets') }}/img/icons/unicons/margin.png"
                          width="22"
                          height="22"
                          alt="Margin" />
                      </div>
                      <div class="d-flex justify-content-between align-items-end w-100 flex-wrap gap-2">
                        <div class="d-flex flex-column">
                      
                          <span>Margin</span>
                          <h5 class="mb-0">{{ number_format($marginLastYear, 0) }},-</h5>
                        </div>                    
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <!--/ Total Income -->
      </div>
      <div class="col-md-12 col-lg-4 mb-4">
        <div class="card h-100">
          <div class="card-header d-flex align-items-center justify-content-between">
            <h5 class="card-title m-0 me-2">Grafik Invoice {{$lastYear}}</h5>         
          </div>
          <div class="card-body">
            <div class="d-flex justify-content-start">
              <div class="d-flex pe-4">
                <div class="me-3">
                  <span class="badge bg-label-success p-2"><i class="bx bx-wallet text-success"></i></span>
                </div>
                <div>
                  <h5 class="card-title mb-1">{{ number_format($totalInvPaidLastYear, 0, ',', '.') }},-</h5>     
                  <small>Paid</small>
                </div>
              </div>
              <div class="d-flex">
                <div class="me-3">
                  <span class="badge bg-label-danger p-2"
                    ><i class="bx bx-dollar text-danger"></i
                  ></span>
                </div>
                <div>
                  <h5 class="card-title mb-1">{{ number_format($totalBonLastYear, 0, ',', '.') }}</h5>
                  <small>Unpaid</small>
                </div>
              </div>
            </div>
            <div id="totalBalanceChartLastYear" class="border-bottom mb-3"></div>
            {{-- <div class="d-flex justify-content-between">
              <small class="text-muted"
                >You have done <span class="fw-medium">57.6%</span> more sales.<br />Check your new badge in
                your profile.</small
              >
              <div>
                <span class="badge bg-label-warning p-2"
                  ><i class="bx bx-chevron-right text-warning scaleX-n1-rtl"></i
                ></span>
              </div>
            </div> --}}
          </div>
        </div>
      </div>
      <!--/ Total Income -->
    </div>
  {{-- Data Last Year --}}

  <div class="row">
    <div class="col-md-12 col-lg-12 mb-4 mb-md-0">
      <div class="card">
        <div class="table-responsive text-nowrap">
          <table class="table text-nowrap">
            <thead>
              <tr>
                <th>Invoice</th>
                <th>Constumer</th>
                <th>Pembayaran</th>
                <th>Order Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody class="table-border-bottom-0">
              @foreach($invoiceData as $invoice)
                  <tr>
                    <td>
                      <div class="d-flex align-items-center">
                          @php
                              $imagePath = '';
                              if (Str::startsWith($invoice->invoice_number, 'S')) {
                                  $imagePath = 'sales.png';
                              } elseif (Str::startsWith($invoice->invoice_number, 'P')) {
                                  $imagePath = 'project.png';
                              }
                          @endphp
                          <img src="{{ asset('assets/img/icons/unicons/' . $imagePath) }}" alt="{{ $invoice->invoice_number }}" height="32" width="32" class="me-2" />
                          <div class="d-flex flex-column">
                            <span class="fw-medium lh-1">{{ $invoice->invoice_number }} - {{ \Carbon\Carbon::parse($invoice->created_at)->format('Y') }}</span>
                              <small class="text-muted">{{ $invoice->invoice_name }}</small>
                          </div>
                      </div>
                    </td>
                    <td>
                      <div class="d-flex align-items-center">
                          @php
                              $imagePath = '';
                              $customer = \App\Models\Customer::where('uuid', $invoice->customer_uuid)->first();
                              
                              if ($customer) {
                                  if ($customer->customer_type == 'individual') {
                                      $imagePath = 'user.png';
                                  } elseif ($customer->customer_type == 'biro') {
                                      $imagePath = 'biro.png';
                                  } elseif ($customer->customer_type == 'instansi') {
                                      $imagePath = 'instansi.png';
                                  }
                              }
                          @endphp
                          <img src="{{ asset('assets/img/icons/unicons/' . $imagePath) }}" alt="{{ $invoice->invoice_number }}" height="32" width="32" class="me-2" />
                          <div class="d-flex flex-column">
                              <span class="fw-medium lh-1">{{ $customer->name }}</span>
                              <small class="text-muted">{{ ucfirst($customer->customer_type) }}</small>
                          </div>
                      </div>
                    </td>  
                    <td>
                      <div class="text-muted lh-1">
                        <span class="text-primary fw-medium">Rp. {{ number_format($invoice->total_amount, 0) }}</span>/{{ number_format($invoice->panjar_amount, 0) }}
                      </div>
                      <small class="text-muted">
                        @if($invoice->status == 0)
                            Belum Bayar
                        @elseif($invoice->status == 1)
                            Panjar
                        @endif
                      </small>   
                    </td>
                    <td>
                      @if($invoice->status == 0)
                          <div class="progress">
                              <div class="progress-bar bg-danger" role="progressbar" style="width: 10%" aria-valuenow="20" aria-valuemin="0" aria-valuemax="100">                                
                              </div>
                          </div>
                      @elseif($invoice->status == 1)
                          @php
                              $percentage = ($invoice->panjar_amount / $invoice->total_amount) * 100;
                          @endphp
                          <div class="progress">
                              <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $percentage }}%" aria-valuenow="{{ $percentage }}" aria-valuemin="0" aria-valuemax="100">
                                {{ number_format($percentage, 2) }}%
                              </div>
                          </div>
                      @endif
                    </td>
                    <td>
                      <div class="dropdown">
                          <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                              <i class="bx bx-dots-vertical-rounded"></i>
                          </button>
                          <div class="dropdown-menu">
                            <a class="dropdown-item" href="{{ url('/bisnis/invoice/add') }}?invoiceNumber={{ $invoice->invoice_number }}&customerUuid={{ $invoice->customer_uuid }}" target="_blank"><i class="bx bx-edit-alt me-1"></i> Lihat Invoice</a>
                          </div>
                      </div>
                    </td>
                  </tr>
              @endforeach
              </tbody>
              
          </table>
        </div>
      </div>
    </div>
  
  </div>
</div>
@endsection

@push('footer-script')
  <script src="{{ asset('assets') }}/vendor/libs/apex-charts/apexcharts.js"></script>  
  <script src="{{ asset('assets') }}/vendor/libs/sweetalert2/sweetalert2.js"></script>
@endpush

@push('footer-Sec-script')
<script>         
  var totIncomeSen   = {{ $totIncomeSen }};   
  var totIncomeSel   = {{ $totIncomeSel }};   
  var totIncomeRab   = {{ $totIncomeRab }};   
  var totIncomeKam   = {{ $totIncomeKam }};   
  var totIncomeJum   = {{ $totIncomeJum }};   
  var totIncomeSab   = {{ $totIncomeSab }};   
  
  var totOutcomeSen   = {{ $totOutcomeSen }};   
  var totOutcomeSel   = {{ $totOutcomeSel }};   
  var totOutcomeRab   = {{ $totOutcomeRab }};   
  var totOutcomeKam   = {{ $totOutcomeKam }};   
  var totOutcomeJum   = {{ $totOutcomeJum }};   
  var totOutcomeSab   = {{ $totOutcomeSab }};   
  
  var incomeJanYear   = {{ $incomeJanYear }};   
  var incomeFebYear   = {{ $incomeFebYear }};   
  var incomeMarYear   = {{ $incomeMarYear }};   
  var incomeAprYear   = {{ $incomeAprYear }};   
  var incomeMayYear   = {{ $incomeMayYear }};   
  var incomeJunYear   = {{ $incomeJunYear }};   
  var incomeJulYear   = {{ $incomeJulYear }};   
  var incomeAugYear   = {{ $incomeAugYear }};   
  var incomeSepYear   = {{ $incomeSepYear }};   
  var incomeOctYear   = {{ $incomeOctYear }};   
  var incomeNovYear   = {{ $incomeNovYear }};   
  var incomeDecYear   = {{ $incomeDecYear }}; 
  
  var incomeJanLastYear   = {{ $incomeJanLastYear }};   
  var incomeFebLastYear   = {{ $incomeFebLastYear }};   
  var incomeMarLastYear   = {{ $incomeMarLastYear }};   
  var incomeAprLastYear   = {{ $incomeAprLastYear }};   
  var incomeMayLastYear   = {{ $incomeMayLastYear }};   
  var incomeJunLastYear   = {{ $incomeJunLastYear }};   
  var incomeJulLastYear   = {{ $incomeJulLastYear }};   
  var incomeAugLastYear   = {{ $incomeAugLastYear }};   
  var incomeSepLastYear   = {{ $incomeSepLastYear }};   
  var incomeOctLastYear   = {{ $incomeOctLastYear }};   
  var incomeNovLastYear   = {{ $incomeNovLastYear }};   
  var incomeDecLastYear   = {{ $incomeDecLastYear }};
  
  var invoiceJan = {{ $countInvJan }};
  var invoiceFeb = {{ $countInvFeb }};
  var invoiceMar = {{ $countInvMar }};
  var invoiceApr = {{ $countInvApr }};
  var invoiceMay = {{ $countInvMay }};
  var invoiceJun = {{ $countInvJun }};
  var invoiceJul = {{ $countInvJul }};
  var invoiceAug = {{ $countInvAug }};
  var invoiceSep = {{ $countInvSep }};
  var invoiceOct = {{ $countInvOct }};
  var invoiceNov = {{ $countInvNov }};
  var invoiceDec = {{ $countInvDec }};

  var invoiceJanLast = {{ $countInvLastJan }};
  var invoiceFebLast = {{ $countInvLastFeb }};
  var invoiceMarLast = {{ $countInvLastMar }};
  var invoiceAprLast = {{ $countInvLastApr }};
  var invoiceMayLast = {{ $countInvLastMay }};
  var invoiceJunLast = {{ $countInvLastJun }};
  var invoiceJulLast = {{ $countInvLastJul }};
  var invoiceAugLast = {{ $countInvLastAug }};
  var invoiceSepLast = {{ $countInvLastSep }};
  var invoiceOctLast = {{ $countInvLastOct }};
  var invoiceNovLast = {{ $countInvLastNov }};
  var invoiceDecLast = {{ $countInvLastDec }};
  
  var bulan           = {!! json_encode($bulan) !!};
  var bulanLalu       = {!! json_encode($bulanLalu) !!};
  var duaBulanLalu    = {!! json_encode($duaBulanLalu) !!};

  
  var incomeWeek1 = {{ number_format($incomeWeek1, 0, '.', '') }};
  var incomeWeek2 = {{ number_format($incomeWeek2, 0, '.', '') }};
  var incomeWeek3 = {{ number_format($incomeWeek3, 0, '.', '') }};
  var incomeWeek4 = {{ number_format($incomeWeek4, 0, '.', '') }};
  
  var incPastWeek1 = {{ number_format($incPastWeek1, 0, '.', '') }};
  var incPastWeek2 = {{ number_format($incPastWeek2, 0, '.', '') }};
  var incPastWeek3 = {{ number_format($incPastWeek3, 0, '.', '') }};
  var incPastWeek4 = {{ number_format($incPastWeek4, 0, '.', '') }};
  
  var marginWeek1 = {{ number_format($marginWeek1, 0, '.', '') }};
  var marginWeek2 = {{ number_format($marginWeek2, 0, '.', '') }};
  var marginWeek3 = {{ number_format($marginWeek3, 0, '.', '') }};
  var marginWeek4 = {{ number_format($marginWeek4, 0, '.', '') }};
  
  var margPastWeek1 = {{ number_format($margPastWeek1, 0, '.', '') }};
  var margPastWeek2 = {{ number_format($margPastWeek2, 0, '.', '') }};
  var margPastWeek3 = {{ number_format($margPastWeek3, 0, '.', '') }};
  var margPastWeek4 = {{ number_format($margPastWeek4, 0, '.', '') }};


  var incomeThisMonth = {{ number_format($incomeThisMonth, 0, '.', '') }};
  var incomeLastMonth = {{ number_format($incomeLastMonth, 0, '.', '') }};
  var incomweToMonth  = {{ number_format($incomweToMonth, 0, '.', '') }};

  var sisaSaldoPercen     = {{ number_format($sisaSaldoPercentage, 0, '.', '') }};
  var incomeMonthly     = {{ number_format($incomeMounthlyPercentage, 0, '.', '') }};
  var bonMonthly        = {{ number_format($bonMonthlyPercentage, 0, '.', '') }};
  
  var margin            = {{ number_format($marginPercentage, 0, '.', '') }};
  
  
</script>
<script src="{{ asset('assets') }}/js/app-ecommerce-dashboard.js"></script>
<script>
  @if(session('response'))
      var response = @json(session('response'));
      showSweetAlert(response);
  @endif
</script>  
@endpush
