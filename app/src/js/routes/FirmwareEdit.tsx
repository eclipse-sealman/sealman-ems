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

import { FieldsInterface, Form, useHandleCatch, useLoader } from "@arteneo/forge";
import { MemoryOutlined } from "@mui/icons-material";
import axios from "axios";
import React from "react";
import { useNavigate, useParams } from "react-router";
import Surface from "~app/components/Common/Surface";
import SurfaceTitle from "~app/components/Common/SurfaceTitle";
import { FirmwareInterface } from "~app/entities/Firmware/definitions";
import editEnabledHardwareFilesFields from "~app/entities/Firmware/editEnabledHardwareFilesFields";
import getEditSourceExternalUrlFields from "~app/entities/Firmware/editSourceExternalUrl";
import getEditSourceUploadFields from "~app/entities/Firmware/editSourceUpload";
import { getFeatureName } from "~app/entities/Firmware/utilities";
import CrudFieldset from "~app/fieldsets/CrudFieldset";

const FirmwareEdit = () => {
    const navigate = useNavigate();
    const { id } = useParams();
    const handleCatch = useHandleCatch();
    const { showLoader, hideLoader } = useLoader();

    const [firmware, setFirmware] = React.useState<undefined | FirmwareInterface>(undefined);

    React.useEffect(() => load(), []);

    const load = () => {
        showLoader();

        axios
            .get("/firmware/" + id)
            .then((response) => {
                setFirmware(response.data);
                hideLoader();
            })
            .catch((error) => {
                hideLoader();
                handleCatch(error);
            });
    };

    if (typeof firmware === "undefined") {
        return null;
    }

    let endpoint = "";
    let fields: FieldsInterface = {};

    const allowEditRequiredFirmware = firmware?.deny?.editRequiredFirmware ? false : true;

    if (firmware.enableHardwareFiles) {
        const getFields = editEnabledHardwareFilesFields(
            firmware.deviceType,
            firmware.feature,
            allowEditRequiredFirmware,
            firmware.id,
        );
        fields = getFields();
        endpoint = "/firmware/" + firmware.id + "/enabledhardwarefiles/edit";
    }

    if (firmware.sourceType === "upload") {
        const getFields = getEditSourceUploadFields(
            firmware.deviceType,
            firmware.feature,
            allowEditRequiredFirmware,
            firmware.id,
        );
        fields = getFields();
        endpoint = "/firmware/" + firmware.id + "/source/upload/edit";
    }

    if (firmware.sourceType === "externalUrl") {
        const getFields = getEditSourceExternalUrlFields(
            firmware.deviceType,
            firmware.feature,
            allowEditRequiredFirmware,
            firmware.id,
        );
        fields = getFields();
        endpoint = "/firmware/" + firmware.id + "/source/externalurl/edit";
    }

    return (
        <>
            <SurfaceTitle
                {...{
                    title: "route.title.firmware",
                    titleTo: "/firmware/list",
                    subtitle: "route.subtitle.detailsRepresentationDeviceTypeAndFeature",
                    subtitleVariables: {
                        representation: firmware.representation,
                        deviceType: firmware.deviceType?.name,
                        feature: getFeatureName(firmware.deviceType, firmware.feature),
                    },
                    hint: "route.hint.edit",
                    icon: <MemoryOutlined />,
                }}
            />
            <Surface>
                <Form
                    {...{
                        initialValues: firmware,
                        endpoint,
                        children: (
                            <CrudFieldset
                                {...{
                                    fields,
                                    backButtonProps: { onClick: () => navigate("/firmware/list") },
                                }}
                            />
                        ),
                        onSubmitSuccess: (defaultOnSubmitSuccess) => {
                            defaultOnSubmitSuccess();
                            navigate("/firmware/list");
                        },
                        fields,
                    }}
                />
            </Surface>
        </>
    );
};

export default FirmwareEdit;
