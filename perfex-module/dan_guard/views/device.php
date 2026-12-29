<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <!-- Colonne principale -->
            <div class="col-md-8">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="pull-right">
                            <?php if ($device->status === 'active') { ?>
                                <?php echo form_open(admin_url('dan_guard/lock/' . $device->id), ['class' => 'display-inline-block', 'onsubmit' => "return confirm('" . _l('dan_guard_lock') . " ?');"]); ?>
                                    <button type="submit" class="btn btn-danger"><i class="fa fa-lock"></i> <?php echo _l('dan_guard_lock'); ?></button>
                                <?php echo form_close(); ?>
                            <?php } ?>
                            <?php if ($device->status === 'locked') { ?>
                                <?php echo form_open(admin_url('dan_guard/unlock/' . $device->id), ['class' => 'display-inline-block']); ?>
                                    <button type="submit" class="btn btn-success"><i class="fa fa-unlock"></i> <?php echo _l('dan_guard_unlock'); ?></button>
                                <?php echo form_close(); ?>
                            <?php } ?>
                            <?php if ($device->status !== 'released' && $device->status !== 'pending') { ?>
                                <?php echo form_open(admin_url('dan_guard/release/' . $device->id), ['class' => 'display-inline-block', 'onsubmit' => "return confirm('" . _l('dan_guard_release') . " ?');"]); ?>
                                    <button type="submit" class="btn btn-info"><?php echo _l('dan_guard_release'); ?></button>
                                <?php echo form_close(); ?>
                            <?php } ?>
                        </div>
                        <h4 class="no-margin"><?php echo html_escape($device->device_name ?: ('#' . $device->id)); ?></h4>
                        <p class="text-muted"><?php echo html_escape($device->model); ?></p>
                        <hr class="hr-panel-heading" />
                        <?php if ($this->dan_guard_model->is_reset_suspected($device)) { ?>
                            <div class="alert alert-danger">
                                <strong><?php echo _l('dan_guard_reset_suspected'); ?></strong><br>
                                <?php echo _l('dan_guard_reset_suspected_help'); ?>
                            </div>
                        <?php } ?>
                        <table class="table table-borderless">
                            <tr><td><strong><?php echo _l('dan_guard_status'); ?></strong></td>
                                <td><?php echo _l('dan_guard_status_' . $device->status); ?></td></tr>
                            <tr><td><strong><?php echo _l('dan_guard_imei'); ?></strong></td><td><?php echo html_escape($device->imei); ?></td></tr>
                            <tr><td><strong><?php echo _l('dan_guard_serial'); ?></strong></td><td><?php echo html_escape($device->serial); ?></td></tr>
                            <tr><td><strong><?php echo _l('dan_guard_last_checkin'); ?></strong></td>
                                <td><?php echo $device->last_checkin ? _dt($device->last_checkin) : '-'; ?></td></tr>
                            <?php
                            $frp_labels = ['applied' => 'label-success', 'failed' => 'label-danger', 'unsupported' => 'label-warning', 'not_configured' => 'label-warning'];
                            $frp        = isset($frp_labels[$device->frp_status]) ? $device->frp_status : 'unknown';
                            ?>
                            <tr><td><strong><?php echo _l('dan_guard_frp_status'); ?></strong></td>
                                <td>
                                    <?php if (in_array($device->status, ['active', 'locked'], true)) { ?>
                                        <span class="label <?php echo $frp_labels[$frp] ?? 'label-default'; ?>"><?php echo _l('dan_guard_frp_status_' . $frp); ?></span>
                                        <br><small class="text-muted"><?php echo _l('dan_guard_frp_status_' . $frp . '_help'); ?></small>
                                    <?php } else { ?>-<?php } ?>
                                </td></tr>
                        </table>

                        <?php if ($device->status === 'pending' && $device->enrollment_token) { ?>
                        <div class="alert alert-warning">
                            <strong><?php echo _l('dan_guard_enrollment_token'); ?> :</strong>
                            <code><?php echo html_escape($device->enrollment_token); ?></code>
                            <p class="mtop10"><small><?php echo _l('dan_guard_provisioning_help'); ?></small></p>
                            <a href="<?php echo admin_url('dan_guard/provisioning/' . $device->id); ?>" class="btn btn-info btn-sm">
                                <i class="fa fa-qrcode"></i> <?php echo _l('dan_guard_provisioning'); ?>
                            </a>
                        </div>
                        <?php } ?>

                        <!-- Échéances -->
                        <div class="clearfix">
                            <h5 class="pull-left"><?php echo _l('dan_guard_installments'); ?></h5>
                            <?php echo form_open(admin_url('dan_guard/generate_invoices/' . $device->id), ['class' => 'pull-right', 'onsubmit' => "return confirm('" . _l('dan_guard_generate_invoices_confirm') . "');"]); ?>
                                <button type="submit" class="btn btn-xs btn-default"><i class="fa fa-file-text-o"></i> <?php echo _l('dan_guard_generate_invoices'); ?></button>
                            <?php echo form_close(); ?>
                        </div>
                        <table class="table table-striped">
                            <thead><tr>
                                <th><?php echo _l('dan_guard_due_date'); ?></th>
                                <th><?php echo _l('dan_guard_amount'); ?></th>
                                <th><?php echo _l('dan_guard_note'); ?></th>
                                <th><?php echo _l('dan_guard_paid'); ?></th>
                                <th><?php echo _l('invoice'); ?></th>
                                <th></th>
                            </tr></thead>
                            <tbody>
                            <?php foreach ($installments as $it) {
                                $overdue = !$it['paid'] && strtotime($it['due_date']) < time();
                            ?>
                                <tr class="<?php echo $overdue ? 'danger' : ''; ?>">
                                    <td><?php echo _d($it['due_date']); ?></td>
                                    <td><?php echo app_format_money($it['amount'], ''); ?></td>
                                    <td><?php echo html_escape($it['note']); ?></td>
                                    <td><?php echo $it['paid'] ? '<span class="label label-success">'._l('dan_guard_paid').'</span>' : '<span class="label label-default">—</span>'; ?></td>
                                    <td>
                                        <?php if (!empty($it['invoice_id'])) { ?>
                                            <a href="<?php echo admin_url('invoices/list_invoices/' . $it['invoice_id']); ?>" target="_blank">
                                                <?php echo format_invoice_number($it['invoice_id']); ?>
                                            </a>
                                        <?php } else { ?>
                                            <span class="text-muted">—</span>
                                        <?php } ?>
                                    </td>
                                    <td>
                                        <?php if (!$it['paid']) { ?>
                                        <?php echo form_open(admin_url('dan_guard/mark_paid/' . $it['id'] . '/' . $device->id), ['class' => 'display-inline-block']); ?>
                                            <button type="submit" class="btn btn-xs btn-success"><?php echo _l('dan_guard_mark_paid'); ?></button>
                                        <?php echo form_close(); ?>
                                        <?php } ?>
                                        <?php if (empty($it['invoice_id'])) { ?>
                                        <?php echo form_open(admin_url('dan_guard/create_invoice/' . $it['id'] . '/' . $device->id), ['class' => 'display-inline-block']); ?>
                                            <button type="submit" class="btn btn-xs btn-default"><?php echo _l('dan_guard_create_invoice'); ?></button>
                                        <?php echo form_close(); ?>
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>

                        <?php echo form_open(admin_url('dan_guard/add_installment/' . $device->id), ['class' => 'form-inline mtop15']); ?>
                            <input type="number" step="0.01" name="amount" class="form-control input-sm" placeholder="<?php echo _l('dan_guard_amount'); ?>" required>
                            <input type="date" name="due_date" class="form-control input-sm" required>
                            <input type="text" name="note" class="form-control input-sm" placeholder="<?php echo _l('dan_guard_note'); ?>">
                            <button type="submit" class="btn btn-sm btn-default"><?php echo _l('dan_guard_add_installment'); ?></button>
                        <?php echo form_close(); ?>
                    </div>
                </div>
            </div>

            <!-- Journal -->
            <div class="col-md-4">
                <div class="panel_s">
                    <div class="panel-body">
                        <h5><?php echo _l('dan_guard_activity_log'); ?></h5>
                        <ul class="list-unstyled">
                        <?php foreach ($logs as $log) { ?>
                            <li class="mbot10">
                                <small class="text-muted"><?php echo _dt($log['created_at']); ?></small><br>
                                <strong><?php echo html_escape($log['event']); ?></strong>
                                <?php if ($log['data']) { ?><br><code class="text-muted"><?php echo html_escape($log['data']); ?></code><?php } ?>
                            </li>
                        <?php } ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
</body>
</html>
