<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <meta name="csrf-token" content="{{ csrf_token() }}">

  <title>@yield('title', 'Dashboard') - {{ config('app.name') }}</title>

  <!-- Favicons -->
  <link href="{{ asset('assets/img/favicon.png') }}" rel="icon">
  <link href="{{ asset('assets/img/apple-touch-icon.png') }}" rel="apple-touch-icon">

  <!-- Google Fonts -->
  <link href="https://fonts.gstatic.com" rel="preconnect">
  <link href="https://fonts.googleapis.com/css?family=Open+Sans:300,300i,400,400i,600,600i,700,700i|Nunito:300,300i,400,400i,600,600i,700,700i|Poppins:300,300i,400,400i,500,500i,600,600i,700,700i" rel="stylesheet">

  <!-- Vendor CSS Files -->
  <link href="{{ asset('assets/vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
  <link href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">
  <link href="{{ asset('assets/vendor/boxicons/css/boxicons.min.css') }}" rel="stylesheet">
  <link href="{{ asset('assets/vendor/quill/quill.snow.css') }}" rel="stylesheet">
  <link href="{{ asset('assets/vendor/quill/quill.bubble.css') }}" rel="stylesheet">
  <link href="{{ asset('assets/vendor/remixicon/remixicon.css') }}" rel="stylesheet">
  <link href="{{ asset('assets/vendor/simple-datatables/style.css') }}" rel="stylesheet">

  <!-- Template Main CSS File -->
  <link href="{{ asset('assets/css/style.css') }}" rel="stylesheet">
  <!-- Custom Theme CSS -->
  <link href="{{ asset('assets/css/custom.css') }}" rel="stylesheet">

  @stack('styles')
</head>

<body>

  @include('partials.header')

  @include('partials.password-modal')

  @include('partials.sidebar')

  <main id="main" class="main">
    @include('partials.flash')
    @yield('content')
  </main><!-- End #main -->

  @include('partials.footer')

  <a href="#" class="back-to-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>

  <!-- Vendor JS Files -->
  <script src="{{ asset('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
  <script src="{{ asset('assets/vendor/simple-datatables/simple-datatables.js') }}"></script>
  <script>
    window.__pageDataTables = window.__pageDataTables || [];
    if (window.simpleDatatables && window.simpleDatatables.DataTable && !window.simpleDatatables.__wrappedForPageSearch) {
      var __DT = window.simpleDatatables.DataTable;
      window.simpleDatatables.DataTable = function () {
        var instance = new (Function.prototype.bind.apply(__DT, [null].concat(Array.prototype.slice.call(arguments))))();
        try { window.__pageDataTables.push(instance); } catch (e) {}
        return instance;
      };
      window.simpleDatatables.DataTable.prototype = __DT.prototype;
      Object.keys(__DT).forEach(function (k) { try { window.simpleDatatables.DataTable[k] = __DT[k]; } catch (e) {} });
      window.simpleDatatables.__wrappedForPageSearch = true;
    }
  </script>

  <!-- Template Main JS File -->
  <script src="{{ asset('assets/js/main.js') }}"></script>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      if (window.simpleDatatables && window.simpleDatatables.DataTable) {
        document.querySelectorAll('table.datatable').forEach(function (el) {
          try {
            new window.simpleDatatables.DataTable(el);
          } catch (e) {}
        });
      }

      var form = document.getElementById('headerPageSearchForm');
      var input = document.getElementById('headerPageSearchInput');
      if (!form || !input) return;

      function clearHighlights(root) {
        root.querySelectorAll('mark.page-search-hit').forEach(function (mark) {
          var parent = mark.parentNode;
          parent.replaceChild(document.createTextNode(mark.textContent), mark);
          parent.normalize();
        });
      }

      function highlightInNode(node, termLower) {
        if (node.nodeType === Node.TEXT_NODE) {
          var text = node.nodeValue;
          var lower = text.toLowerCase();
          var idx = lower.indexOf(termLower);
          if (idx === -1) return 0;
          var frag = document.createDocumentFragment();
          var last = 0;
          var count = 0;
          while (idx !== -1) {
            if (idx > last) frag.appendChild(document.createTextNode(text.slice(last, idx)));
            var mark = document.createElement('mark');
            mark.className = 'page-search-hit';
            mark.textContent = text.slice(idx, idx + termLower.length);
            frag.appendChild(mark);
            count++;
            last = idx + termLower.length;
            idx = lower.indexOf(termLower, last);
          }
          if (last < text.length) frag.appendChild(document.createTextNode(text.slice(last)));
          node.parentNode.replaceChild(frag, node);
          return count;
        }
        if (node.nodeType !== Node.ELEMENT_NODE) return 0;
        var tag = node.tagName;
        if (['SCRIPT','STYLE','NOSCRIPT','MARK','INPUT','TEXTAREA','SELECT','OPTION','BUTTON'].indexOf(tag) !== -1) return 0;
        if (node.classList && node.classList.contains('search-bar')) return 0;
        var total = 0;
        var children = Array.prototype.slice.call(node.childNodes);
        for (var i = 0; i < children.length; i++) total += highlightInNode(children[i], termLower);
        return total;
      }

      function runSearch(term) {
        var main = document.getElementById('main');
        if (!main) return;
        clearHighlights(main);
        var q = (term || '').trim();
        var tables = window.__pageDataTables || [];
        if (!q) {
          tables.forEach(function (dt) { try { if (dt && dt.search) dt.search(''); } catch (e) {} });
          input.classList.remove('is-invalid');
          return;
        }

        tables.forEach(function (dt) { try { if (dt && dt.search) dt.search(q); } catch (e) {} });
        var hits = highlightInNode(main, q.toLowerCase());
        var first = main.querySelector('mark.page-search-hit');
        if (first) first.scrollIntoView({ behavior: 'smooth', block: 'center' });
        if (tables.length === 0 && hits === 0) {
          input.classList.add('is-invalid');
          setTimeout(function () { input.classList.remove('is-invalid'); }, 1200);
        } else {
          input.classList.remove('is-invalid');
        }
      }

      form.addEventListener('submit', function (e) {
        e.preventDefault();
        runSearch(input.value);
      });
      input.addEventListener('input', function () {
        if (!this.value.trim()) runSearch('');
      });
    });
  </script>

  @stack('scripts')
</body>

</html>
