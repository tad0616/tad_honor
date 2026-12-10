<div class="container-fluid tad-honor-admin">
  <{if $now_op|default:false}>
      <{include file="$xoops_rootpath/modules/$xoops_dirname/templates/op_`$now_op`.tpl"}>
  <{/if}>
</div>

<script type="text/javascript">
    (function () {
        function initTooltips() {
            var els = document.querySelectorAll('[data-bs-toggle="tooltip"], [data-toggle="tooltip"]');
            if (window.bootstrap && bootstrap.Tooltip) {
                els.forEach(function (el) { new bootstrap.Tooltip(el); });
            } else if (window.jQuery && $.fn.tooltip) {
                $(els).tooltip();
            }
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initTooltips);
        } else {
            initTooltips();
        }
    })();
</script>
