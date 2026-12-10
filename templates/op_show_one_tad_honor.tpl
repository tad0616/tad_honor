<section class="tad-honor tad-honor-detail confetti_part">
    <{if ($show_confetti|default:0) == 1}>
        <canvas id="canvas" aria-hidden="true"></canvas>
        <script src="<{$xoops_url}>/modules/tad_honor/class/confetti.js" defer></script>
    <{/if}>

    <article id="confetti_content" class="tad-honor-card">
        <header class="tad-honor-detail-header">
            <img src="<{$xoops_url}>/modules/tad_honor/images/medal.svg" alt="" aria-hidden="true" class="tad-honor-detail-icon">
            <div>
                <h2><{$honor_title|default:''}></h2>
                <p class="tad-honor-meta"><{$lang_views_info|default:''}></p>
            </div>
        </header>

        <!--詳細內容-->
        <div class="tad-honor-content">
            <{$honor_content|default:''}>
        </div>

        <!--相關連結-->
        <{if $honor_url|default:false}>
            <div class="alert alert-warning tad-honor-url">
                <i class="fa fa-link" aria-hidden="true"></i>
                <{$smarty.const._MD_TADHONOR_HONOR_URL}><{$smarty.const._TAD_FOR}><a href="<{$honor_url|default:''}>" target="_blank" rel="noopener noreferrer"><{$honor_url|default:''}><span class="visually-hidden"><{$smarty.const._MD_TADHONOR_NEW_WINDOW}></span></a>
            </div>
        <{/if}>

        <{if $show_honor_sn_files|default:false}>
            <div class="tad-honor-files">
                <{$show_honor_sn_files|default:''}>
            </div>
        <{/if}>

        <footer class="tad-honor-detail-footer">
            <a href="<{$xoops_url}>/modules/tad_honor/index.php" class="btn btn-outline-secondary"><i class="fa fa-list" aria-hidden="true"></i> <{$smarty.const._MD_TADHONOR_LIST}></a>
            <span class="tad-honor-actions">
                <{if $can_manage|default:false}>
                    <button type="button" onclick="delete_tad_honor_func()" class="btn btn-sm btn-danger"><i class="fa fa-trash" aria-hidden="true"></i> <{$smarty.const._TAD_DEL}></button>
                    <a href="<{$xoops_url}>/modules/tad_honor/index.php?op=tad_honor_form&honor_sn=<{$honor_sn|default:''}>" class="btn btn-sm btn-warning"><i class="fa fa-pencil" aria-hidden="true"></i> <{$smarty.const._TAD_EDIT}></a>
                <{/if}>
                <{if ($tad_honor_adm|default:false) or ($post_power|default:false)}>
                    <a href="<{$xoops_url}>/modules/tad_honor/index.php?op=tad_honor_form" class="btn btn-sm btn-primary"><i class="fa fa-square-plus" aria-hidden="true"></i> <{$smarty.const._TAD_ADD}></a>
                <{/if}>
            </span>
        </footer>
    </article>
            <{if $can_manage|default:false}>
                <form id="tad-honor-delete-form" action="<{$xoops_url}>/modules/tad_honor/index.php" method="post" class="d-none">
                    <{$token_form|default:''}>
                    <input type="hidden" name="op" value="delete_tad_honor">
                    <input type="hidden" name="honor_sn" value="<{$honor_sn|default:''}>">
                </form>
                <script>
                    function delete_tad_honor_func() {
                        if (window.confirm('<{$smarty.const._MD_TADHONOR_DELETE_CONFIRM}>')) {
                            document.getElementById('tad-honor-delete-form').submit();
                        }
                    }
                </script>
            <{/if}>
</section>
