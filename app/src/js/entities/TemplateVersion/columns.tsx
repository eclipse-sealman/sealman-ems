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

import { CollectionRepresentationColumn, ColumnsInterface, EnumColumn, getColumns, TextColumn } from "@arteneo/forge";
import React from "react";
import TemplateVersionResultDuplicate from "~app/components/Details/Template/TemplateVersionResultDuplicate";
import ResultDialogTemplateVersionDetails from "~app/components/Table/actions/ResultDialogTemplateVersionDetails";
import BuilderActionsColumn from "~app/components/Table/columns/BuilderActionsColumn";
import ConfigShowColumn from "~app/components/Table/columns/ConfigShowColumn";
import CreatedAtByColumn from "~app/components/Table/columns/CreatedAtByColumn";
import MasqueradeTypeColumn from "~app/components/Table/columns/MasqueradeTypeColumn";
import UpdatedAtByColumn from "~app/components/Table/columns/UpdatedAtByColumn";
import { DeviceConfigurationTypeInterface } from "~app/entities/DeviceType/definitions";
import FirmwareNameColumn from "~app/entities/Firmware/columns/FirmwareNameColumn";
import DetachProduction from "~app/entities/TemplateVersion/actions/DetachProduction";
import DetachStaging from "~app/entities/TemplateVersion/actions/DetachStaging";
import SelectProduction from "~app/entities/TemplateVersion/actions/SelectProduction";
import SelectStaging from "~app/entities/TemplateVersion/actions/SelectStaging";
import { cidr } from "~app/enums/Cidr";

const composeGetColumns = (deviceType: DeviceConfigurationTypeInterface, limited: boolean, limitedVpn: boolean) => {
    const columns: ColumnsInterface = {
        name: <TextColumn />,
        description: <TextColumn />,
    };

    if (deviceType.hasConfig1) {
        columns.config1 = <ConfigShowColumn />;
    }

    if (deviceType.hasConfig2) {
        columns.config2 = <ConfigShowColumn />;
    }

    if (deviceType.hasConfig3) {
        columns.config3 = <ConfigShowColumn />;
    }

    if (deviceType.hasFirmware1) {
        columns.firmware1 = <FirmwareNameColumn {...{ path: "firmware1" }} />;
    }

    if (deviceType.hasFirmware2) {
        columns.firmware2 = <FirmwareNameColumn {...{ path: "firmware2" }} />;
    }

    if (deviceType.hasFirmware3) {
        columns.firmware3 = <FirmwareNameColumn {...{ path: "firmware3" }} />;
    }

    columns.accessTags = <CollectionRepresentationColumn />;
    columns.deviceLabels = <CollectionRepresentationColumn />;

    if (!limited && !limitedVpn) {
        columns.deviceDescription = <TextColumn />;
    }

    if (!limited && !limitedVpn && deviceType.isEndpointDevicesAvailable) {
        columns.virtualSubnetCidr = <EnumColumn {...{ enum: cidr }} />;
    }

    if (!limited && !limitedVpn && deviceType.isMasqueradeAvailable) {
        columns.masqueradeType = <MasqueradeTypeColumn />;
    }

    columns.createdAt = <CreatedAtByColumn />;
    columns.updatedAt = <UpdatedAtByColumn />;
    columns.actions = (
        <BuilderActionsColumn
            {...{
                render: ({ editAction, deleteAction }) => (
                    <>
                        <ResultDialogTemplateVersionDetails />
                        <DetachStaging />
                        <DetachProduction />
                        <SelectStaging />
                        <SelectProduction />
                        {editAction}
                        <TemplateVersionResultDuplicate />
                        {deleteAction}
                    </>
                ),
            }}
        />
    );

    return getColumns(columns);
};

export default composeGetColumns;
