// Copyright (c) 2025 Contributors to the Eclipse Foundation.
//
// See the NOTICE file(s) distributed with this work for additional
// information regarding copyright ownership.
//
// This program and the accompanying materials are made available under the
// terms of the Apache License, Version 2.0 which is available at
// https://www.apache.org/licenses/LICENSE-2.0
//
// SPDX-License-Identifier: Apache-2.0

import { getColumns, RepresentationColumn, TextColumn } from "@arteneo/forge";
import React from "react";
import BuilderActionsColumn from "~app/components/Table/columns/BuilderActionsColumn";
import CreatedAtByColumn from "~app/components/Table/columns/CreatedAtByColumn";
import DeviceTypeColumn from "~app/components/Table/columns/DeviceTypeColumn";
import TextSqueezedCopyColumn from "~app/components/Table/columns/TextSqueezedCopyColumn";
import UpdatedAtByColumn from "~app/components/Table/columns/UpdatedAtByColumn";
import FirmwareDownload from "~app/entities/Firmware/actions/FirmwareDownload";
import FirmwareShowExternalUrl from "~app/entities/Firmware/actions/FirmwareShowExternalUrl";
import FirmwareShowUpdatePath from "~app/entities/Firmware/actions/FirmwareShowUpdatePath";
import RedirectFirmwareHardwareFiles from "~app/entities/Firmware/actions/RedirectFirmwareHardwareFiles";
import FirmwareNameExtendedColumn from "~app/entities/Firmware/columns/FirmwareNameExtendedColumn";

const columns = {
    deviceType: <DeviceTypeColumn />,
    name: <FirmwareNameExtendedColumn />,
    version: <TextColumn />,
    requiredFirmware: <RepresentationColumn />,
    filename: <TextColumn />,
    md5: <TextSqueezedCopyColumn />,
    uuid: <TextSqueezedCopyColumn />,
    createdAt: <CreatedAtByColumn />,
    updatedAt: <UpdatedAtByColumn />,
    actions: (
        <BuilderActionsColumn
            {...{
                render: ({ editAction, duplicateAction, deleteAction }) => (
                    <>
                        <RedirectFirmwareHardwareFiles />
                        {editAction}
                        <FirmwareDownload />
                        <FirmwareShowExternalUrl />
                        <FirmwareShowUpdatePath />
                        {duplicateAction}
                        {deleteAction}
                    </>
                ),
            }}
        />
    ),
};

export default getColumns(columns);
