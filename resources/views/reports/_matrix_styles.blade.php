<style>
.matrix-scroll { max-width: 100%; overflow-x: auto; overflow-y: visible; -webkit-overflow-scrolling: touch; }
.matrix-table { font-size: .78rem; border-collapse: separate; border-spacing: 0; min-width: max-content; }
.matrix-table th, .matrix-table td { white-space: nowrap; vertical-align: middle; }
.matrix-table .date-col { min-width: 44px; padding: .25rem .2rem; }
.matrix-table .date-num { font-weight: 700; font-size: .8rem; line-height: 1; }
.matrix-table .date-day { font-size: .62rem; color: #6c757d; line-height: 1.1; }
.matrix-table .bg-offday { background: #f3f4f6 !important; }
.matrix-table .cell-status .badge { font-size: .62rem; padding: .25em .35em; }
.sticky-col { position: sticky; background: #fff; z-index: 2; }
.sticky-no { left: 0; min-width: 44px; width: 44px; z-index: 3; }
.sticky-nis { left: 44px; min-width: 110px; z-index: 3; }
.sticky-name { left: 154px; min-width: 180px; z-index: 3; box-shadow: 2px 0 4px rgba(0,0,0,.04); }
.sticky-kelas { left: 334px; min-width: 90px; z-index: 3; box-shadow: 2px 0 4px rgba(0,0,0,.04); }
thead .sticky-col { z-index: 4; background: #fff; }
thead tr:nth-child(1) .sticky-col { z-index: 5; }
tfoot .sticky-col { background: #f8f9fa; z-index: 3; }
.matrix-table tbody tr:hover td { background: #fff7ed; }
.matrix-table tbody tr:hover .sticky-col { background: #fff7ed; }
.matrix-table tbody tr:hover .bg-offday { background: #fdebd2 !important; }
@media print {
  .matrix-scroll { overflow: visible !important; }
  .sticky-col { position: static !important; box-shadow: none !important; }
  .matrix-table { font-size: 9px; }
  .matrix-table .date-col { min-width: 22px; padding: 1px; }
}
</style>