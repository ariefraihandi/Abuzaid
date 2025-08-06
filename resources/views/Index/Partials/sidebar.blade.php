<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">
    <div class="app-brand demo">
      <a href="index.html" class="app-brand-link">
        <span class="app-brand-logo demo">
            <img src="{{ asset('assets') }}/img/icons/brands/ami-logo.png" alt="AMI Fast Logo" width="35">
        </span>

        <span class="app-brand-text demo menu-text fw-bold ms-2">
          <img src="{{ asset('assets') }}/img/icons/brands/fast.png" alt="AMI Fast Logo" width="120">
        </span>
      </a>

      <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto">
        <i class="bx bx-chevron-left bx-sm align-middle"></i>
      </a>
    </div>

    <div class="menu-inner-shadow"></div>
  @if (!function_exists('isActiveSubMenu'))
    @php
    function isActiveSubMenu($url)
    {
        // Ambil URL saat ini
        $currentUrl = request()->path();

        // Pecah currentUrl menjadi array berdasarkan '/'
        $currentUrlParts = explode('/', $currentUrl);

        // Pecah URL input menjadi array berdasarkan '.'
        if (strpos($url, '.') !== false) {
            $urlParts = explode('.', $url);
        } else {
            $urlParts = explode('/', $url);
        }

        // Hitung jumlah segmen dalam URL
        $segmentCount = count($urlParts);

        // Ambil bagian yang relevan dari URL input
        if ($segmentCount === 2) {
            // Jika URL memiliki 2 segmen, ambil elemen terakhir
            $targetPart = $urlParts[1];
        } elseif ($segmentCount === 3) {
            // Jika URL memiliki 3 segmen, ambil elemen tengah
            $targetPart = $urlParts[1];
        } else {
            // Jika tidak, ambil elemen terakhir sebagai fallback
            $targetPart = end($urlParts);
        }

        // Ambil bagian yang relevan dari URL saat ini
        $currentPart = isset($currentUrlParts[1]) ? $currentUrlParts[1] : '';

        // Periksa apakah targetPart cocok dengan currentPart
        return $targetPart === $currentPart ? 'active open' : '';
    }
@endphp

      
          @endif

          @if (!function_exists('isActiveChildSubMenu'))
            @php
              function isActiveChildSubMenu($childRoute)
              {
                  $currentUrl = str_replace('/', '.', request()->path());
                  return $childRoute == $currentUrl ? 'active' : '';
              }
            @endphp
          @endif

          <ul class="menu-inner py-1">
            @php
              $sortedSidebar = $sidebar ? $sidebar->sortBy('menu.order') : collect(); 
              // $sortedSidebar = $sidebar->sortBy('menu.order');
            @endphp
            @if($sortedSidebar->isNotEmpty())
              @foreach($sortedSidebar as $accessMenu)
                  <li class="menu-header small text-uppercase">
                      <span class="menu-header-text">{{ $accessMenu->menu->menu_name }}</span>
                  </li>
                  @php                    
                      $sortedAccessSubs = $accessMenu->accessSubs->sortBy('menuSub.order');
                  @endphp
                  @foreach($sortedAccessSubs as $accessSub)
                      @if($accessSub->menuSub->menu_id == $accessMenu->menu_id)
                          <li class="menu-item {{ isActiveSubMenu($accessSub->menuSub->url) }}">
                              <a href="{{ $accessSub->menuSub->itemsub != 1 ? route($accessSub->menuSub->url) : 'javascript:void(0);' }}" class="menu-link {{ $accessSub->menuSub->itemsub != 0 ? 'menu-toggle' : '' }}">
                                  <i class="menu-icon tf-icons {{ $accessSub->menuSub->icon }}"></i>                
                                  <div class="text-truncate" data-i18n="{{ ucfirst($accessSub->menuSub->title) }}">{{ ucfirst($accessSub->menuSub->title) }}</div>
                              </a>
                              @if($accessSub->menuSub->itemsub != 0)
                                  @php                                    
                                      $sortedAccessSubChildren = $accessSub->accessSubChildren->sortBy('menuSubChild.order');                        
                                  @endphp
                                  <ul class="menu-sub">
                                      @foreach($sortedAccessSubChildren as $accessSubChild)
                                          @if($accessSubChild->menuSubChild->id_submenu == $accessSub->menuSub->id) <!-- Check to ensure child belongs to the correct submenu -->
                                              <li class="menu-item {{ isActiveChildSubMenu($accessSubChild->menuSubChild->url) }}">
                                                  <a href="{{ route($accessSubChild->menuSubChild->url) }}" class="menu-link">
                                                      <div class="text-truncate" data-i18n="{{ ucfirst($accessSubChild->menuSubChild->title) }}">{{ ucfirst($accessSubChild->menuSubChild->title) }}</div>
                                                  </a>
                                              </li>
                                          @endif
                                      @endforeach
                                  </ul>
                              @endif
                          </li>
                      @endif
                  @endforeach
              @endforeach
            @endif
            {{-- <li class="menu-item active open">
              <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon tf-icons bx bx-book-open"></i>
                <div class="text-truncate" data-i18n="Soal">Menu</div>
              </a>
              <ul class="menu-sub">
                <li class="menu-item active">
                  <a href="admin/menus/menulist" class="menu-link">
                    <div class="text-truncate" data-i18n="Tambah Menu">Tambah Menu</div>
                  </a>
                </li>
                
                
              </ul>
            </li> --}}
        </ul>
</aside>