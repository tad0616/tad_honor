<section class="tad-honor tad-honor-list confetti_part">
    <{if ($show_confetti|default:0) == 1}>
        <canvas id="canvas" aria-hidden="true"></canvas>
        <script src="<{$xoops_url}>/modules/tad_honor/class/confetti.js" defer></script>
    <{/if}>

    <header class="tad-honor-hero">
        <img src="<{$xoops_url}>/modules/tad_honor/images/trophy.svg" alt="" aria-hidden="true" class="tad-honor-hero-icon">
        <h1><{$smarty.const._MD_TADHONOR_SMNAME1}></h1>
    </header>

    <script>
        //操作按鈕依目前使用者權限即時產生，不寫入共用的 JSON 快取
        var tadHonorAdm = <{if $tad_honor_adm|default:false}>true<{else}>false<{/if}>;
        var tadHonorPostPower = <{if $post_power|default:false}>true<{else}>false<{/if}>;
        var tadHonorUid = <{$uid|default:0}>;
        function tadHonorFunctionFormatter(value, row) {
            if (!tadHonorAdm && !(tadHonorPostPower && tadHonorUid > 0 && tadHonorUid === row.honor_uid)) {
                return '';
            }
            return '<span class="tad-honor-actions">'
                + '<button type="button" onclick="delete_tad_honor_func(' + row.honor_sn + ')" class="btn btn-sm btn-danger" data-bs-toggle="tooltip" title="<{$smarty.const._TAD_DEL}>" aria-label="<{$smarty.const._TAD_DEL}>"><i class="fa fa-trash" aria-hidden="true"></i></button>'
                + '<a href="<{$xoops_url}>/modules/tad_honor/index.php?op=tad_honor_form&honor_sn=' + row.honor_sn + '" class="btn btn-sm btn-warning" data-bs-toggle="tooltip" title="<{$smarty.const._TAD_EDIT}>" aria-label="<{$smarty.const._TAD_EDIT}>"><i class="fa fa-pencil" aria-hidden="true"></i></a>'
                + '</span>';
        }
        if (typeof downloadFile !== 'function') {
            //附件小圖示的下載函式（整頁共用一份）
            function downloadFile(sn, filename) {
                var link = document.createElement('a');
                link.href = 'index.php?op=tufdl&files_sn=' + encodeURIComponent(sn) + (filename ? '&fn=' + filename : '');
                if (filename) {
                    try { link.download = decodeURIComponent(filename); } catch (e) { /* 檔名解碼失敗時交給瀏覽器處理 */ }
                }
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            }
        }
    </script>

    <div id="confetti_content" class="tad-honor-card">
        <table aria-label="<{$smarty.const._MD_TADHONOR_LIST}>" data-toggle="table" data-pagination="true" data-search="true" data-mobile-responsive="true" data-url="<{$xoops_upload_url|default:''}>/tad_honor_data.json?v=<{$json_version|default:''}>" class="table table-hover tad-honor-table">
            <thead>
                <tr>
                    <th scope="col" data-field="honor_date" data-sortable="true" class="text-center text-nowrap">
                        <{$smarty.const._MD_TADHONOR_HONOR_DATE}>
                    </th>
                    <th scope="col" data-field="honor_title_link">
                        <{$smarty.const._MD_TADHONOR_HONOR_TITLE}>
                    </th>
                    <th scope="col" data-field="honor_unit" data-sortable="true" class="text-center text-nowrap">
                        <{$smarty.const._MD_TADHONOR_HONOR_UNIT}>
                    </th>
                    <{if ($tad_honor_adm|default:false) or ($post_power|default:false)}>
                        <th scope="col" data-field="honor_function" data-formatter="tadHonorFunctionFormatter" data-searchable="false" class="text-center text-nowrap"><{$smarty.const._TAD_FUNCTION}></th>
                    <{/if}>
                </tr>
            </thead>
        </table>
    </div>

    <{if ($tad_honor_adm|default:false) or ($post_power|default:false)}>
        <div class="tad-honor-toolbar">
            <a href="<{$xoops_url}>/modules/tad_honor/index.php?op=tad_honor_form" class="btn btn-primary tad-honor-add"><i class="fa fa-square-plus" aria-hidden="true"></i> <{$smarty.const._TAD_ADD}></a>
        </div>
    <{/if}>
    <{if ($tad_honor_adm|default:false) or ($post_power|default:false)}>
        <form id="tad-honor-delete-form" action="<{$xoops_url}>/modules/tad_honor/index.php" method="post" class="d-none">
            <{$token_form|default:''}>
            <input type="hidden" name="op" value="delete_tad_honor">
            <input type="hidden" name="honor_sn" id="tad-honor-delete-sn" value="">
        </form>
        <script>
            function delete_tad_honor_func(honor_sn) {
                if (!window.confirm('<{$smarty.const._MD_TADHONOR_DELETE_CONFIRM}>')) {
                    return;
                }
                document.getElementById('tad-honor-delete-sn').value = honor_sn;
                document.getElementById('tad-honor-delete-form').submit();
            }
        </script>
    <{/if}>
</section>
